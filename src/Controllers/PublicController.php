<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\View;
use App\Services\MailService;

final class PublicController
{
    private const CANONICAL_CATEGORIES = [
        'Silog Meals',
        'Unli Meals',
        'Soup Meals',
        'Kare-Kare',
        'Snacks',
        '99ers Combo',
    ];

    private const GALLERY_CAPTIONS = [
        1 => 'Friends sharing sizzling plates at Alva Resto Silog House',
        2 => 'Barkada dining table enjoying Filipino comfort meals',
        3 => 'Warm evening ambiance inside Alva Resto on Rodriguez Street',
        4 => 'Diners enjoying freshly cooked Silog favorites together',
        5 => 'Evening guests dining at Alva Resto Silog House',
        6 => 'Family meal gathering at Alva Resto in San Jose, Antique',
        7 => 'Happy customers celebrating over hearty plates at Alva Resto',
        8 => 'Cozy dining corner filled with diners enjoying hot meals',
        9 => 'Group of diners posing after a satisfying Silog feast',
        10 => 'Smiling guests enjoying Unli Meals and combos at Alva Resto',
        11 => 'Students and friends dining together at Alva Resto',
        12 => 'Lively dinner crowd inside Alva Resto Silog House',
        13 => 'Customers sharing crispy sisig and soup bowls',
        14 => 'Weekend dining vibe at Alva Resto on Rodriguez Street',
        15 => 'Guests enjoying fresh Lutong Bahay dishes at Alva Resto',
        16 => 'Community diners gathered at Alva Resto Silog House',
    ];

    public function home(): void
    {
        $pdo = Database::getConnection();

        $promoStmt = $pdo->prepare(
            'SELECT id, title, subtitle, badge_text, discount_label
             FROM promotions
             WHERE is_active = TRUE
               AND (starts_at IS NULL OR starts_at <= NOW())
               AND (ends_at IS NULL OR ends_at >= NOW())
             ORDER BY id DESC
             LIMIT 6'
        );
        $promoStmt->execute();
        $promotions = $promoStmt->fetchAll();

        $mostOrderedStmt = $pdo->prepare(
            "SELECT m.id, m.name, m.category, m.description, m.price, m.image_url, m.is_available, m.is_featured,
                    COALESCE(SUM(oi.quantity), 0) AS total_ordered
             FROM menu_items m
             INNER JOIN order_items oi ON oi.menu_item_id = m.id
             INNER JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
             WHERE m.is_available = TRUE
             GROUP BY m.id
             ORDER BY total_ordered DESC, m.id ASC
             LIMIT 6"
        );
        $mostOrderedStmt->execute();
        $mostOrdered = $mostOrderedStmt->fetchAll();
        $usingOrderFallback = false;

        if ($mostOrdered === []) {
            $usingOrderFallback = true;
            $fallbackStmt = $pdo->prepare(
                'SELECT id, name, category, description, price, image_url, is_available, is_featured, 0 AS total_ordered
                 FROM menu_items
                 WHERE is_available = TRUE AND is_featured = TRUE
                 ORDER BY id ASC
                 LIMIT 6'
            );
            $fallbackStmt->execute();
            $mostOrdered = $fallbackStmt->fetchAll();
        }

        // Public trending searches only surface queries with actual menu matches (prevents spam/defacement).
        $searchTrendStmt = $pdo->prepare(
            "SELECT normalized_query,
                    MAX(query_text) AS display_query,
                    COUNT(*) AS search_count,
                    MAX(matched_count) AS max_matches
             FROM menu_search_logs
             WHERE normalized_query <> ''
               AND matched_count > 0
               AND searched_at >= NOW() - INTERVAL '30 days'
             GROUP BY normalized_query
             ORDER BY search_count DESC, MAX(searched_at) DESC
             LIMIT 6"
        );
        $searchTrendStmt->execute();
        $trendingSearches = $searchTrendStmt->fetchAll();

        $requestedDishes = [];
        if ($trendingSearches !== []) {
            $topTerm = (string) $trendingSearches[0]['normalized_query'];
            $matchStmt = $pdo->prepare(
                'SELECT id, name, category, description, price, image_url, is_available, is_featured
                 FROM menu_items
                 WHERE is_available = TRUE
                   AND (name ILIKE :term OR category ILIKE :term OR description ILIKE :term)
                 ORDER BY is_featured DESC, name ASC
                 LIMIT 3'
            );
            $matchStmt->execute([':term' => '%' . $topTerm . '%']);
            $requestedDishes = $matchStmt->fetchAll();
        }

        if ($requestedDishes === []) {
            $reqFallback = $pdo->prepare(
                'SELECT id, name, category, description, price, image_url, is_available, is_featured
                 FROM menu_items
                 WHERE is_available = TRUE
                 ORDER BY is_featured DESC, price ASC, id ASC
                 LIMIT 3'
            );
            $reqFallback->execute();
            $requestedDishes = $reqFallback->fetchAll();
        }

        View::render('public/home', [
            'title' => 'Home',
            'description' => 'Alva Resto Silog House — Freshly cooked Filipino Silog meals, Unli Sisig, Pares, Batchoy, Kare-Kare, and 99ers Combos open daily 8:00 AM – 10:00 PM in San Jose, Antique.',
            'preloadImage' => '/assets/images/alva-bg.webp',
            'promotions' => $promotions,
            'mostOrdered' => $mostOrdered,
            'usingOrderFallback' => $usingOrderFallback,
            'trendingSearches' => $trendingSearches,
            'requestedDishes' => $requestedDishes,
        ], 'layouts/main');
    }

    public function about(): void
    {
        View::render('public/about', [
            'title' => 'Our Story',
            'description' => 'Learn about Alva Resto Silog House — serving freshly cooked Lutong Bahay Filipino comfort food daily from 8:00 AM – 10:00 PM at Rodriguez Street, Brgy. 8, San Jose, Antique.',
            'preloadImage' => '/assets/images/old-logo.webp',
        ], 'layouts/main');
    }

    public function menu(): void
    {
        $pdo = Database::getConnection();

        $rawQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $searchQuery = mb_substr($rawQuery, 0, 120);
        $selectedCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

        // Build filtered query with prepared statement
        $conditions = [];
        $params = [];

        if ($selectedCategory !== '') {
            $conditions[] = 'category = :category';
            $params[':category'] = $selectedCategory;
        }

        if ($searchQuery !== '') {
            $conditions[] = '(name ILIKE :term OR category ILIKE :term OR description ILIKE :term)';
            $params[':term'] = '%' . $searchQuery . '%';
        }

        $sql = 'SELECT id, name, category, description, price, image_url, is_available, is_featured FROM menu_items';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY is_available DESC, is_featured DESC, name ASC LIMIT 200';

        $itemsStmt = $pdo->prepare($sql);
        $itemsStmt->execute($params);
        $items = $itemsStmt->fetchAll();

        // Compute category counts from loaded rows when unfiltered; query DB only when filtered.
        $dbCounts = [];
        $totalAllItems = 0;
        if ($selectedCategory === '' && $searchQuery === '') {
            foreach ($items as $row) {
                $catName = (string) $row['category'];
                $dbCounts[$catName] = ($dbCounts[$catName] ?? 0) + 1;
                $totalAllItems++;
            }
        } else {
            $catStmt = $pdo->prepare('SELECT category, COUNT(*) AS item_count FROM menu_items GROUP BY category');
            $catStmt->execute();
            foreach ($catStmt->fetchAll() as $row) {
                $catName = (string) $row['category'];
                $cnt = (int) $row['item_count'];
                $dbCounts[$catName] = $cnt;
                $totalAllItems += $cnt;
            }
        }

        $categories = [];
        foreach (self::CANONICAL_CATEGORIES as $catName) {
            if (isset($dbCounts[$catName])) {
                $categories[$catName] = $dbCounts[$catName];
                unset($dbCounts[$catName]);
            }
        }
        foreach ($dbCounts as $extraName => $extraCount) {
            $categories[$extraName] = $extraCount;
        }

        // Log non-empty search query into menu_search_logs (deduplicated per session to curb spam/bloat)
        if ($searchQuery !== '') {
            $normalized = mb_strtolower((string) preg_replace('/\s+/', ' ', $searchQuery));
            if ($normalized !== '') {
                $logged = $_SESSION['_logged_searches'] ?? [];
                if (!is_array($logged)) {
                    $logged = [];
                }
                $lastLoggedAt = (int) ($logged[$normalized] ?? 0);
                if (count($logged) < 25 && (time() - $lastLoggedAt) >= 60) {
                    $logStmt = $pdo->prepare(
                        'INSERT INTO menu_search_logs (query_text, normalized_query, matched_count, user_id)
                         VALUES (:query_text, :normalized_query, :matched_count, :user_id)'
                    );
                    $logStmt->execute([
                        ':query_text' => $searchQuery,
                        ':normalized_query' => mb_substr($normalized, 0, 160),
                        ':matched_count' => count($items),
                        ':user_id' => Auth::id(),
                    ]);
                    $logged[$normalized] = time();
                    $_SESSION['_logged_searches'] = $logged;
                }
            }
        }

        // Top trending matched search terms (last 30 days)
        $trendStmt = $pdo->prepare(
            "SELECT normalized_query, MAX(query_text) AS label, COUNT(*) AS hits
             FROM menu_search_logs
             WHERE normalized_query <> ''
               AND matched_count > 0
               AND searched_at >= NOW() - INTERVAL '30 days'
             GROUP BY normalized_query
             ORDER BY hits DESC, MAX(searched_at) DESC
             LIMIT 8"
        );
        $trendStmt->execute();
        $trendingChips = $trendStmt->fetchAll();

        View::render('public/menu', [
            'title' => 'Menu',
            'description' => 'Browse and order from Alva Resto Silog House — Silog Meals, Unli Meals, Soup Meals, Kare-Kare, Snacks, and 99ers Combos.',
            'items' => $items,
            'categories' => $categories,
            'totalAllItems' => $totalAllItems,
            'selectedCategory' => $selectedCategory,
            'searchQuery' => $searchQuery,
            'trendingChips' => $trendingChips,
        ], 'layouts/main');
    }

    public function gallery(): void
    {
        $photos = [];
        for ($i = 1; $i <= 16; $i++) {
            $photos[] = [
                'src' => "/assets/images/customer-{$i}.webp",
                'alt' => self::GALLERY_CAPTIONS[$i] ?? "Alva Resto Silog House dining photo {$i}",
            ];
        }

        View::render('public/gallery', [
            'title' => 'Gallery',
            'description' => 'See Alva Resto Silog House dishes, our menu board, and happy diners at Rodriguez Street, San Jose, Antique.',
            'preloadImage' => '/assets/menu/supersisig.webp',
            'photos' => $photos,
        ], 'layouts/main');
    }

    public function contact(): void
    {
        $user = Auth::user();
        View::render('public/contact', [
            'title' => 'Contact Us',
            'description' => 'Visit Alva Resto Silog House daily (8:00 AM – 10:00 PM) at Rodriguez Street, Brgy. 8, San Jose, Antique, call 0997 612 3892, or send us an inquiry.',
            'prefillName' => $user['fullname'] ?? '',
            'prefillEmail' => $user['email'] ?? '',
        ], 'layouts/main');
    }

    public function submitContact(): void
    {
        Csrf::requireValid();

        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($fullname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 || $subject === '' || $message === '') {
            flash('error', 'Please complete all fields with a valid email address.');
            redirect('/contact');
        }

        // Rate-limit contact submissions per IP (max 5 / 15 minutes)
        $pdo = Database::getConnection();
        $rateStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE action = 'CONTACT_INQUIRY'
               AND ip_address = :ip
               AND created_at >= NOW() - INTERVAL '15 minutes'"
        );
        $rateStmt->execute([':ip' => client_ip()]);
        if ((int) $rateStmt->fetchColumn() >= 5) {
            flash('error', 'Too many inquiries sent recently. Please wait 15 minutes or call 0997 612 3892.');
            redirect('/contact');
        }

        $summary = sprintf(
            'Sender: %s <%s> | Subject: %s | Message: %s',
            mb_substr($fullname, 0, 100),
            mb_substr($email, 0, 150),
            mb_substr($subject, 0, 150),
            mb_substr($message, 0, 500)
        );

        Logger::log(Auth::id(), $email, 'CONTACT_INQUIRY', $summary);

        $mailResult = (new MailService())->sendContactInquiry($fullname, $email, $subject, $message);
        if (!$mailResult['ok']) {
            error_log('[AlvaResto Contact Mailer] ' . ($mailResult['error'] ?? 'unknown'));
        }

        flash('success', 'Message received! Thank you for reaching out to Alva Resto Silog House.');
        redirect('/contact');
    }
}
