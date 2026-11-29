<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\View;
use App\Services\MailService;
use PDO;

final class AdminController
{
    private const CATEGORIES = [
        'Silog Meals',
        'Unli Meals',
        'Soup Meals',
        'Kare-Kare',
        'Snacks',
        '99ers Combo',
    ];

    private const ORDER_STATUSES = [
        'pending',
        'preparing',
        'ready',
        'completed',
        'cancelled',
    ];

    public function __construct(
        private readonly MailService $mailService = new MailService()
    ) {
    }

    public function dashboard(): void
    {
        Auth::requireAdmin();
        $pdo = Database::getConnection();

        $kpiStmt = $pdo->prepare(
            "SELECT u.total_users, u.total_customers,
                    o.total_orders, o.pending_orders, o.completed_revenue
             FROM (
                 SELECT COUNT(*) AS total_users,
                        COUNT(*) FILTER (WHERE role = 'customer') AS total_customers
                 FROM users
             ) u
             CROSS JOIN (
                 SELECT COUNT(*) AS total_orders,
                        COUNT(*) FILTER (WHERE status = 'pending') AS pending_orders,
                        COALESCE(SUM(total_amount) FILTER (WHERE status = 'completed'), 0) AS completed_revenue
                 FROM orders
             ) o"
        );
        $kpiStmt->execute();
        $kpis = $kpiStmt->fetch() ?: [
            'total_users' => 0,
            'total_customers' => 0,
            'total_orders' => 0,
            'pending_orders' => 0,
            'completed_revenue' => 0,
        ];

        $mostOrderedStmt = $pdo->prepare(
            "SELECT COALESCE(m.name, oi.item_name) AS dish_name,
                    COALESCE(m.category, 'Archived') AS category,
                    SUM(oi.quantity) AS total_qty,
                    SUM(oi.subtotal) AS total_revenue
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
             LEFT JOIN menu_items m ON m.id = oi.menu_item_id
             GROUP BY COALESCE(m.name, oi.item_name), COALESCE(m.category, 'Archived')
             ORDER BY total_qty DESC, total_revenue DESC
             LIMIT 10"
        );
        $mostOrderedStmt->execute();
        $mostOrdered = $mostOrderedStmt->fetchAll();

        $mostSearchedStmt = $pdo->prepare(
            "SELECT normalized_query,
                    COUNT(*) AS search_count,
                    ROUND(AVG(matched_count)::numeric, 1) AS avg_matched,
                    (ARRAY_AGG(matched_count ORDER BY searched_at DESC))[1] AS latest_matched,
                    MAX(searched_at) AS last_searched_at
             FROM menu_search_logs
             WHERE normalized_query <> ''
               AND searched_at >= NOW() - INTERVAL '30 days'
             GROUP BY normalized_query
             ORDER BY search_count DESC, last_searched_at DESC
             LIMIT 10"
        );
        $mostSearchedStmt->execute();
        $mostSearched = $mostSearchedStmt->fetchAll();

        $recentOrdersStmt = $pdo->prepare(
            'SELECT id, order_code, customer_name, order_type, total_amount, status, created_at
             FROM orders
             ORDER BY created_at DESC, id DESC
             LIMIT 10'
        );
        $recentOrdersStmt->execute();
        $recentOrders = $recentOrdersStmt->fetchAll();

        View::render('admin/dashboard', [
            'title' => 'Dashboard',
            'kpis' => $kpis,
            'mostOrdered' => $mostOrdered,
            'mostSearched' => $mostSearched,
            'recentOrders' => $recentOrders,
        ], 'layouts/admin');
    }

    public function menu(): void
    {
        Auth::requireAdmin();
        $pdo = Database::getConnection();

        $categoryFilter = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

        $conditions = [];
        $params = [];

        if ($categoryFilter !== '') {
            $conditions[] = 'category = :category';
            $params[':category'] = $categoryFilter;
        }
        if ($search !== '') {
            $conditions[] = '(name ILIKE :term OR description ILIKE :term OR category ILIKE :term)';
            $params[':term'] = '%' . $search . '%';
        }

        $sql = 'SELECT id, name, category, description, price, image_url, is_available, is_featured FROM menu_items';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY category ASC, name ASC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        $editItem = null;
        if ($editId > 0) {
            $editStmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = :id LIMIT 1');
            $editStmt->execute([':id' => $editId]);
            $row = $editStmt->fetch();
            $editItem = $row !== false ? $row : null;
        }

        View::render('admin/menu', [
            'title' => 'Menu Management',
            'items' => $items,
            'editItem' => $editItem,
            'categories' => self::CATEGORIES,
            'localImages' => $this->listLocalMenuImages(),
            'categoryFilter' => $categoryFilter,
            'searchQuery' => $search,
        ], 'layouts/admin');
    }

    public function createMenu(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $validated = $this->validateMenuInput($_POST);
        if ($validated['error'] !== null) {
            flash('error', $validated['error']);
            redirect('/admin/menu');
        }

        $data = $validated['data'];
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO menu_items (name, category, description, price, image_url, is_available, is_featured)
             VALUES (:name, :category, :description, :price, :image_url, :is_available, :is_featured)
             RETURNING id'
        );
        $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindValue(':category', $data['category'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'], PDO::PARAM_STR);
        $stmt->bindValue(':price', $data['price'], PDO::PARAM_STR);
        $stmt->bindValue(':image_url', $data['image_url'], PDO::PARAM_STR);
        $stmt->bindValue(':is_available', $data['is_available'], PDO::PARAM_BOOL);
        $stmt->bindValue(':is_featured', $data['is_featured'], PDO::PARAM_BOOL);
        $stmt->execute();

        $newId = (int) $stmt->fetchColumn();
        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'MENU_CREATED',
            sprintf('Created dish #%d: %s (%s, ₱%s)', $newId, $data['name'], $data['category'], $data['price'])
        );

        flash('success', 'Dish "' . $data['name'] . '" added to menu.');
        redirect('/admin/menu');
    }

    public function updateMenu(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'Invalid dish ID.');
            redirect('/admin/menu');
        }

        $validated = $this->validateMenuInput($_POST);
        if ($validated['error'] !== null) {
            flash('error', $validated['error']);
            redirect('/admin/menu?edit=' . $id);
        }

        $data = $validated['data'];
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE menu_items
             SET name = :name,
                 category = :category,
                 description = :description,
                 price = :price,
                 image_url = :image_url,
                 is_available = :is_available,
                 is_featured = :is_featured,
                 updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindValue(':category', $data['category'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'], PDO::PARAM_STR);
        $stmt->bindValue(':price', $data['price'], PDO::PARAM_STR);
        $stmt->bindValue(':image_url', $data['image_url'], PDO::PARAM_STR);
        $stmt->bindValue(':is_available', $data['is_available'], PDO::PARAM_BOOL);
        $stmt->bindValue(':is_featured', $data['is_featured'], PDO::PARAM_BOOL);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            flash('error', 'Dish not found.');
            redirect('/admin/menu');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'MENU_UPDATED',
            sprintf('Updated dish #%d: %s (₱%s)', $id, $data['name'], $data['price'])
        );

        flash('success', 'Dish "' . $data['name'] . '" updated.');
        redirect('/admin/menu');
    }

    public function toggleMenu(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        $field = (string) ($_POST['field'] ?? '');

        if ($id <= 0 || !in_array($field, ['is_available', 'is_featured'], true)) {
            flash('error', 'Invalid toggle request.');
            redirect('/admin/menu');
        }

        $pdo = Database::getConnection();
        $sql = $field === 'is_available'
            ? 'UPDATE menu_items SET is_available = NOT is_available, updated_at = NOW() WHERE id = :id RETURNING name, is_available'
            : 'UPDATE menu_items SET is_featured = NOT is_featured, updated_at = NOW() WHERE id = :id RETURNING name, is_featured';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            flash('error', 'Dish not found.');
            redirect('/admin/menu');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'MENU_UPDATED',
            sprintf('Toggled %s for dish #%d (%s)', $field, $id, (string) $row['name'])
        );

        flash('success', 'Updated "' . (string) $row['name'] . '".');
        redirect('/admin/menu');
    }

    public function deleteMenu(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'Invalid dish ID.');
            redirect('/admin/menu');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM menu_items WHERE id = :id RETURNING name');
        $stmt->execute([':id' => $id]);
        $deletedName = $stmt->fetchColumn();

        if (!is_string($deletedName) || $deletedName === '') {
            flash('error', 'Dish not found.');
            redirect('/admin/menu');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'MENU_DELETED',
            sprintf('Deleted dish #%d: %s', $id, $deletedName)
        );

        flash('info', 'Deleted "' . $deletedName . '" from menu.');
        redirect('/admin/menu');
    }

    public function orders(): void
    {
        Auth::requireAdmin();
        $pdo = Database::getConnection();

        $rawStatus = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : 'all';
        $statusFilter = in_array($rawStatus, self::ORDER_STATUSES, true) ? $rawStatus : 'all';
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

        $conditions = [];
        $params = [];

        if ($statusFilter !== 'all') {
            $conditions[] = 'status = :status';
            $params[':status'] = $statusFilter;
        }
        if ($search !== '') {
            $conditions[] = '(order_code ILIKE :term OR customer_name ILIKE :term OR customer_email ILIKE :term)';
            $params[':term'] = '%' . $search . '%';
        }

        $sql = 'SELECT * FROM orders';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $itemsByOrder = [];
        if ($orders !== []) {
            $orderIds = array_map(static fn (array $o): int => (int) $o['id'], $orders);
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $itemsStmt = $pdo->prepare(
                "SELECT order_id, item_name, unit_price, quantity, subtotal
                 FROM order_items
                 WHERE order_id IN ({$placeholders})
                 ORDER BY id ASC"
            );
            $itemsStmt->execute($orderIds);
            foreach ($itemsStmt->fetchAll() as $row) {
                $itemsByOrder[(int) $row['order_id']][] = $row;
            }
        }

        View::render('admin/orders', [
            'title' => 'Order Management',
            'orders' => $orders,
            'itemsByOrder' => $itemsByOrder,
            'statuses' => self::ORDER_STATUSES,
            'statusFilter' => $statusFilter,
            'searchQuery' => $search,
        ], 'layouts/admin');
    }

    public function updateOrderStatus(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $newStatus = trim((string) ($_POST['status'] ?? ''));

        if ($orderId <= 0 || !in_array($newStatus, self::ORDER_STATUSES, true)) {
            flash('error', 'Invalid order status update request.');
            redirect('/admin/orders');
        }

        $pdo = Database::getConnection();
        $existingStmt = $pdo->prepare('SELECT id, order_code, customer_name, customer_email, total_amount, status FROM orders WHERE id = :id LIMIT 1');
        $existingStmt->execute([':id' => $orderId]);
        $existing = $existingStmt->fetch();

        if ($existing === false) {
            flash('error', 'Order not found.');
            redirect('/admin/orders');
        }

        $currentStatus = (string) $existing['status'];
        if ($currentStatus === $newStatus) {
            flash('info', sprintf('Order %s is already marked as %s.', (string) $existing['order_code'], ucfirst($newStatus)));
            redirect('/admin/orders');
        }

        if (in_array($currentStatus, ['completed', 'cancelled'], true)) {
            flash('error', sprintf('Order %s is already %s and cannot be changed.', (string) $existing['order_code'], $currentStatus));
            redirect('/admin/orders');
        }

        $stmt = $pdo->prepare(
            'UPDATE orders
             SET status = :status, updated_at = NOW()
             WHERE id = :id
             RETURNING id, order_code, customer_name, customer_email, total_amount, status'
        );
        $stmt->execute([
            ':status' => $newStatus,
            ':id' => $orderId,
        ]);
        $order = $stmt->fetch();

        if ($order === false) {
            flash('error', 'Order not found.');
            redirect('/admin/orders');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'ORDER_STATUS_UPDATED',
            sprintf('Order %s updated: %s -> %s', (string) $order['order_code'], $currentStatus, $newStatus)
        );

        $mailResult = $this->mailService->sendOrderStatusUpdate($order, $newStatus);
        if ($mailResult['ok']) {
            flash('success', sprintf('Order %s updated to %s and customer notified via email.', (string) $order['order_code'], ucfirst($newStatus)));
        } else {
            flash('info', sprintf('Order %s updated to %s (email notification could not be sent: %s).', (string) $order['order_code'], ucfirst($newStatus), (string) ($mailResult['error'] ?? 'SMTP unavailable')));
        }

        redirect('/admin/orders');
    }

    public function promotions(): void
    {
        Auth::requireAdmin();
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT * FROM promotions ORDER BY id DESC LIMIT 100');
        $stmt->execute();
        $promotions = $stmt->fetchAll();

        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        $editPromo = null;
        if ($editId > 0) {
            $editStmt = $pdo->prepare('SELECT * FROM promotions WHERE id = :id LIMIT 1');
            $editStmt->execute([':id' => $editId]);
            $row = $editStmt->fetch();
            $editPromo = $row !== false ? $row : null;
        }

        View::render('admin/promotions', [
            'title' => 'Promotions Management',
            'promotions' => $promotions,
            'editPromo' => $editPromo,
        ], 'layouts/admin');
    }

    public function createPromotion(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $validated = $this->validatePromoInput($_POST);
        if ($validated['error'] !== null) {
            flash('error', $validated['error']);
            redirect('/admin/promotions');
        }

        $d = $validated['data'];
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO promotions (title, subtitle, badge_text, discount_label, is_active, starts_at, ends_at)
             VALUES (:title, :subtitle, :badge_text, :discount_label, :is_active, :starts_at, :ends_at)
             RETURNING id'
        );
        $stmt->bindValue(':title', $d['title'], PDO::PARAM_STR);
        $stmt->bindValue(':subtitle', $d['subtitle'], PDO::PARAM_STR);
        $stmt->bindValue(':badge_text', $d['badge_text'], PDO::PARAM_STR);
        $stmt->bindValue(':discount_label', $d['discount_label'], PDO::PARAM_STR);
        $stmt->bindValue(':is_active', $d['is_active'], PDO::PARAM_BOOL);
        $stmt->bindValue(':starts_at', $d['starts_at'], $d['starts_at'] !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':ends_at', $d['ends_at'], $d['ends_at'] !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->execute();

        $newId = (int) $stmt->fetchColumn();
        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'PROMO_CREATED',
            sprintf('Created promo #%d: %s', $newId, $d['title'])
        );

        flash('success', 'Promotion "' . $d['title'] . '" created.');
        redirect('/admin/promotions');
    }

    public function updatePromotion(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'Invalid promotion ID.');
            redirect('/admin/promotions');
        }

        $validated = $this->validatePromoInput($_POST);
        if ($validated['error'] !== null) {
            flash('error', $validated['error']);
            redirect('/admin/promotions?edit=' . $id);
        }

        $d = $validated['data'];
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE promotions
             SET title = :title,
                 subtitle = :subtitle,
                 badge_text = :badge_text,
                 discount_label = :discount_label,
                 is_active = :is_active,
                 starts_at = :starts_at,
                 ends_at = :ends_at
             WHERE id = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':title', $d['title'], PDO::PARAM_STR);
        $stmt->bindValue(':subtitle', $d['subtitle'], PDO::PARAM_STR);
        $stmt->bindValue(':badge_text', $d['badge_text'], PDO::PARAM_STR);
        $stmt->bindValue(':discount_label', $d['discount_label'], PDO::PARAM_STR);
        $stmt->bindValue(':is_active', $d['is_active'], PDO::PARAM_BOOL);
        $stmt->bindValue(':starts_at', $d['starts_at'], $d['starts_at'] !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':ends_at', $d['ends_at'], $d['ends_at'] !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            flash('error', 'Promotion not found.');
            redirect('/admin/promotions');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'PROMO_UPDATED',
            sprintf('Updated promo #%d: %s', $id, $d['title'])
        );

        flash('success', 'Promotion "' . $d['title'] . '" updated.');
        redirect('/admin/promotions');
    }

    public function togglePromotion(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'Invalid promotion ID.');
            redirect('/admin/promotions');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE promotions
             SET is_active = NOT is_active
             WHERE id = :id
             RETURNING title, is_active'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            flash('error', 'Promotion not found.');
            redirect('/admin/promotions');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'PROMO_UPDATED',
            sprintf('Toggled promo #%d (%s) active=%s', $id, (string) $row['title'], $row['is_active'] ? 'true' : 'false')
        );

        flash('success', 'Promotion "' . (string) $row['title'] . '" status updated.');
        redirect('/admin/promotions');
    }

    public function deletePromotion(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'Invalid promotion ID.');
            redirect('/admin/promotions');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM promotions WHERE id = :id RETURNING title');
        $stmt->execute([':id' => $id]);
        $deletedTitle = $stmt->fetchColumn();

        if (!is_string($deletedTitle) || $deletedTitle === '') {
            flash('error', 'Promotion not found.');
            redirect('/admin/promotions');
        }

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'PROMO_DELETED',
            sprintf('Deleted promo #%d: %s', $id, $deletedTitle)
        );

        flash('info', 'Deleted promotion "' . $deletedTitle . '".');
        redirect('/admin/promotions');
    }

    public function emails(): void
    {
        Auth::requireAdmin();
        $pdo = Database::getConnection();

        $custStmt = $pdo->prepare(
            "SELECT id, fullname, email
             FROM users
             WHERE role = 'customer'
             ORDER BY fullname ASC
             LIMIT 200"
        );
        $custStmt->execute();
        $customers = $custStmt->fetchAll();

        View::render('admin/emails', [
            'title' => 'Promotional Email Center',
            'customers' => $customers,
            'smtpConfigured' => $this->mailService->isConfigured(),
        ], 'layouts/admin');
    }

    public function sendEmail(): void
    {
        Auth::requireAdmin();
        Csrf::requireValid();

        $mode = (string) ($_POST['mode'] ?? 'single');
        $recipientEmail = strtolower(trim((string) ($_POST['recipient_email'] ?? '')));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        $_SESSION['_old'] = [
            'mode' => $mode,
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'message' => $message,
        ];

        if (!in_array($mode, ['single', 'broadcast'], true)) {
            flash('error', 'Invalid recipient mode selected.');
            redirect('/admin/emails');
        }

        if ($subject === '' || mb_strlen($subject) > 150) {
            flash('error', 'Subject is required and must be 150 characters or fewer.');
            redirect('/admin/emails');
        }

        if ($message === '' || mb_strlen($message) > 2000) {
            flash('error', 'Message is required and must be 2000 characters or fewer.');
            redirect('/admin/emails');
        }

        $pdo = Database::getConnection();
        $sentCount = 0;
        $failedCount = 0;
        $lastError = null;

        if ($mode === 'single') {
            if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Please enter a valid recipient email address.');
                redirect('/admin/emails');
            }
            $nameStmt = $pdo->prepare('SELECT fullname FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $nameStmt->execute([':email' => $recipientEmail]);
            $foundName = $nameStmt->fetchColumn();
            $res = $this->mailService->sendPromotionalEmail(
                $recipientEmail,
                is_string($foundName) && $foundName !== '' ? $foundName : 'Valued Customer',
                $subject,
                $message
            );
            if ($res['ok']) {
                $sentCount = 1;
            } else {
                $failedCount = 1;
                $lastError = $res['error'];
            }
        } else {
            $custStmt = $pdo->prepare("SELECT fullname, email FROM users WHERE role = 'customer' ORDER BY id ASC LIMIT 50");
            $custStmt->execute();
            $targets = $custStmt->fetchAll();
            if ($targets === []) {
                flash('error', 'No registered customers found for broadcast.');
                redirect('/admin/emails');
            }
            $batchRes = $this->mailService->sendPromotionalBroadcast($targets, $subject, $message);
            $sentCount = $batchRes['sent'];
            $failedCount = $batchRes['failed'];
            $lastError = $batchRes['last_error'];
        }

        unset($_SESSION['_old']);

        $admin = Auth::user();
        Logger::log(
            $admin !== null ? (int) $admin['id'] : null,
            $admin['email'] ?? null,
            'ADMIN_EMAIL_SENT',
            sprintf('Mode: %s | Subject: %s | Sent: %d | Failed: %d', $mode, $subject, $sentCount, $failedCount)
        );

        if ($sentCount > 0 && $failedCount === 0) {
            flash('success', "Sent promotional email to {$sentCount} recipient(s).");
        } elseif ($sentCount > 0) {
            flash('info', "Sent {$sentCount} email(s); {$failedCount} failed.");
        } else {
            flash('error', 'Email send failed: ' . (string) ($lastError ?? 'SMTP error.'));
        }

        redirect('/admin/emails');
    }

    public function logs(): void
    {
        Auth::requireAdmin();
        $pdo = Database::getConnection();

        $actionFilter = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        if ($actionFilter !== '') {
            $conditions[] = 'action = :action';
            $params[':action'] = $actionFilter;
        }
        if ($search !== '') {
            $conditions[] = '(actor_email ILIKE :term OR details ILIKE :term)';
            $params[':term'] = '%' . $search . '%';
        }

        $whereClause = $conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM activity_logs' . $whereClause);
        $countStmt->execute($params);
        $totalLogs = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalLogs / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $logsStmt = $pdo->prepare(
            'SELECT id, user_id, actor_email, action, details, ip_address, created_at
             FROM activity_logs' . $whereClause . '
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $k => $v) {
            $logsStmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $logsStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $logsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $logsStmt->execute();
        $logs = $logsStmt->fetchAll();

        $actionsStmt = $pdo->prepare('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC');
        $actionsStmt->execute();
        $availableActions = $actionsStmt->fetchAll(PDO::FETCH_COLUMN);

        View::render('admin/logs', [
            'title' => 'System Activity Logs',
            'logs' => $logs,
            'availableActions' => $availableActions,
            'actionFilter' => $actionFilter,
            'searchQuery' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalLogs' => $totalLogs,
        ], 'layouts/admin');
    }

    /**
     * @return array<int, string>
     */
    private function listLocalMenuImages(): array
    {
        $dir = APP_ROOT . '/public/assets/menu';
        if (!is_dir($dir)) {
            return [];
        }
        $files = glob($dir . '/*.webp');
        if ($files === false) {
            return [];
        }
        $paths = array_map(
            static fn (string $file): string => '/assets/menu/' . basename($file),
            $files
        );
        sort($paths);
        return $paths;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{error: ?string, data: array<string, mixed>}
     */
    private function validateMenuInput(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $priceRaw = trim((string) ($input['price'] ?? ''));
        $localImage = trim((string) ($input['local_image'] ?? ''));
        $customUrl = trim((string) ($input['image_url'] ?? ''));
        $isAvailable = isset($input['is_available']);
        $isFeatured = isset($input['is_featured']);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            return ['error' => 'Dish name must be between 2 and 150 characters.', 'data' => []];
        }

        if (!in_array($category, self::CATEGORIES, true)) {
            return ['error' => 'Please select a valid menu category.', 'data' => []];
        }

        if (!is_numeric($priceRaw) || (float) $priceRaw < 0 || (float) $priceRaw > 99999.99) {
            return ['error' => 'Price must be a valid non-negative number.', 'data' => []];
        }

        $imageUrl = $customUrl !== '' ? $customUrl : $localImage;
        if (!$this->isSafeMenuImageUrl($imageUrl)) {
            return ['error' => 'Please pick an existing /assets/menu/*.webp image or provide a valid https:// image URL.', 'data' => []];
        }

        return [
            'error' => null,
            'data' => [
                'name' => $name,
                'category' => $category,
                'description' => $description,
                'price' => number_format((float) $priceRaw, 2, '.', ''),
                'image_url' => $imageUrl,
                'is_available' => $isAvailable,
                'is_featured' => $isFeatured,
            ],
        ];
    }

    private function isSafeMenuImageUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        if (str_starts_with($url, '/assets/menu/') && preg_match('#^/assets/menu/[a-zA-Z0-9._-]+\.webp$#', $url) === 1) {
            return is_file(APP_ROOT . '/public' . $url);
        }

        if (str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false) {
            return mb_strlen($url) <= 255;
        }

        return false;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{error: ?string, data: array<string, mixed>}
     */
    private function validatePromoInput(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $subtitle = trim((string) ($input['subtitle'] ?? ''));
        $badgeText = trim((string) ($input['badge_text'] ?? ''));
        $discountLabel = trim((string) ($input['discount_label'] ?? ''));
        $isActive = isset($input['is_active']);
        $startsRaw = trim((string) ($input['starts_at'] ?? ''));
        $endsRaw = trim((string) ($input['ends_at'] ?? ''));

        if (mb_strlen($title) < 2 || mb_strlen($title) > 150) {
            return ['error' => 'Promotion title must be between 2 and 150 characters.', 'data' => []];
        }

        $startsAt = null;
        if ($startsRaw !== '') {
            $ts = strtotime($startsRaw);
            if ($ts === false) {
                return ['error' => 'Invalid start date/time.', 'data' => []];
            }
            $startsAt = date('c', $ts);
        }

        $endsAt = null;
        if ($endsRaw !== '') {
            $te = strtotime($endsRaw);
            if ($te === false) {
                return ['error' => 'Invalid end date/time.', 'data' => []];
            }
            if ($startsAt !== null && $te < strtotime($startsRaw)) {
                return ['error' => 'End date/time must be after start date/time.', 'data' => []];
            }
            $endsAt = date('c', $te);
        }

        return [
            'error' => null,
            'data' => [
                'title' => $title,
                'subtitle' => $subtitle,
                'badge_text' => mb_substr($badgeText, 0, 60),
                'discount_label' => mb_substr($discountLabel, 0, 60),
                'is_active' => $isActive,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ],
        ];
    }
}
