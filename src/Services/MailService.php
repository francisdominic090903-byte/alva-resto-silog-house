<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    public function isConfigured(): bool
    {
        $smtpUser = env('SMTP_USER');
        $smtpPass = env('SMTP_PASS');

        if ($smtpUser === null || $smtpPass === null) {
            return false;
        }

        return !str_contains($smtpUser, 'your-email')
            && !str_contains($smtpPass, 'your-16-char');
    }

    /**
     * Send an email via SMTP using PHPMailer.
     * Never throws uncaught exceptions; returns ['ok' => bool, 'error' => ?string].
     *
     * @return array{ok: bool, error: ?string}
     */
    public function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $altBody,
        ?string $replyToEmail = null,
        ?string $replyToName = null
    ): array {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'SMTP credentials are not configured.'];
        }

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Invalid recipient email address.'];
        }

        $safeSubject = $this->sanitizeHeader($subject);
        $safeToName = $this->sanitizeHeader($toName);

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = (string) env('SMTP_HOST', 'smtp.gmail.com');
            $mail->SMTPAuth = true;
            $mail->Username = (string) env('SMTP_USER');
            $mail->Password = (string) env('SMTP_PASS');

            $encryption = strtolower((string) env('SMTP_ENCRYPTION', 'tls'));
            $mail->SMTPSecure = $encryption === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) env('SMTP_PORT', '587');
            $mail->Timeout = 10;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $fromEmail = (string) env('SMTP_FROM_EMAIL', (string) env('SMTP_USER'));
            $fromName = $this->sanitizeHeader((string) env('SMTP_FROM_NAME', 'Alva Resto Silog House'));

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail, $safeToName);

            if ($replyToEmail !== null && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyToEmail, $this->sanitizeHeader($replyToName ?? $replyToEmail));
            }

            $mail->isHTML(true);
            $mail->Subject = $safeSubject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $altBody;

            $mail->send();
            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            error_log('[AlvaResto MailService] ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function sendWelcomeEmail(string $toEmail, string $fullname): array
    {
        $appUrl = rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/');
        $content = '<h2 style="margin:0 0 12px;color:#2C1A12;font-size:22px;">Welcome to Alva Resto, ' . e($fullname) . '!</h2>'
            . '<p style="margin:0 0 14px;color:#4B362B;line-height:1.6;">Thank you for creating an account with <strong>Alva Resto Silog House</strong>. You can now browse our daily menu (8:00 AM – 10:00 PM), build your cart, place dine-in, pickup, or delivery orders, and track your order status.</p>'
            . '<p style="margin:0 0 20px;color:#4B362B;line-height:1.6;">Craving Tapsilog, Super Sisig, Pares, Batchoy, or 99ers Combos? Our kitchen on Rodriguez Street is open daily from 8:00 AM – 10:00 PM.</p>'
            . '<a href="' . e($appUrl) . '/menu" style="display:inline-block;background:#F59E0B;color:#000000;font-weight:700;text-decoration:none;padding:12px 24px;border-radius:12px;">Explore Our Menu</a>';

        $html = $this->wrapBrandTemplate('Welcome to Alva Resto Silog House', $content);
        $alt = "Welcome to Alva Resto Silog House, {$fullname}!\n\n"
            . "Your customer account is now active. Browse our menu and place orders daily (8:00 AM – 10:00 PM) at {$appUrl}/menu.\n\n"
            . "Alva Resto Silog House • Rodriguez Street, Brgy. 8, San Jose, Antique • Open Daily: 8:00 AM – 10:00 PM";

        return $this->send($toEmail, $fullname, 'Welcome to Alva Resto Silog House!', $html, $alt);
    }

    /**
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $orderItems
     * @return array{ok: bool, error: ?string}
     */
    public function sendOrderConfirmation(array $order, array $orderItems): array
    {
        $orderCode = (string) ($order['order_code'] ?? '');
        $customerName = (string) ($order['customer_name'] ?? 'Valued Customer');
        $customerEmail = (string) ($order['customer_email'] ?? '');
        $orderTypeLabel = ucwords(str_replace('_', ' ', (string) ($order['order_type'] ?? 'pickup')));
        $paymentLabel = strtoupper((string) ($order['payment_method'] ?? 'cash'));
        $totalFormatted = format_php($order['total_amount'] ?? 0);

        $rowsHtml = '';
        $rowsText = '';
        foreach ($orderItems as $item) {
            $name = (string) ($item['item_name'] ?? '');
            $qty = (int) ($item['quantity'] ?? 1);
            $unit = format_php($item['unit_price'] ?? 0);
            $sub = format_php($item['subtotal'] ?? 0);

            $rowsHtml .= '<tr>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #E7DEC8;">' . e($name) . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #E7DEC8;text-align:center;">' . $qty . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #E7DEC8;text-align:right;">' . e($unit) . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #E7DEC8;text-align:right;font-weight:700;">' . e($sub) . '</td>'
                . '</tr>';

            $rowsText .= "- {$name} x{$qty} @ {$unit} = {$sub}\n";
        }

        $addressBlock = '';
        if (!empty($order['delivery_address'])) {
            $addressBlock = '<p style="margin:6px 0;"><strong>Delivery Address:</strong> ' . e((string) $order['delivery_address']) . '</p>';
        }
        $notesBlock = '';
        if (!empty($order['notes'])) {
            $notesBlock = '<p style="margin:6px 0;"><strong>Notes:</strong> ' . e((string) $order['notes']) . '</p>';
        }

        $content = '<h2 style="margin:0 0 8px;color:#2C1A12;font-size:22px;">Order Received: ' . e($orderCode) . '</h2>'
            . '<p style="margin:0 0 16px;color:#4B362B;">Hi ' . e($customerName) . ', thank you for ordering from <strong>Alva Resto Silog House</strong>! Your order is currently <strong>Pending</strong> and will be prepared fresh.</p>'
            . '<div style="background:#FAF5EB;padding:14px 16px;border-radius:12px;margin-bottom:18px;font-size:14px;">'
            . '<p style="margin:4px 0;"><strong>Order Code:</strong> ' . e($orderCode) . '</p>'
            . '<p style="margin:4px 0;"><strong>Order Type:</strong> ' . e($orderTypeLabel) . '</p>'
            . '<p style="margin:4px 0;"><strong>Payment Method:</strong> ' . e($paymentLabel) . '</p>'
            . $addressBlock
            . $notesBlock
            . '</div>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin-bottom:16px;">'
            . '<thead><tr style="background:#2C1A12;color:#FFFFFF;">'
            . '<th style="padding:10px 8px;text-align:left;">Dish</th>'
            . '<th style="padding:10px 8px;text-align:center;">Qty</th>'
            . '<th style="padding:10px 8px;text-align:right;">Price</th>'
            . '<th style="padding:10px 8px;text-align:right;">Subtotal</th>'
            . '</tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '<tfoot><tr>'
            . '<td colspan="3" style="padding:12px 8px;text-align:right;font-weight:700;font-size:16px;">Total Amount:</td>'
            . '<td style="padding:12px 8px;text-align:right;font-weight:800;font-size:16px;color:#D97706;">' . e($totalFormatted) . '</td>'
            . '</tr></tfoot>'
            . '</table>';

        $html = $this->wrapBrandTemplate('Order Confirmation ' . $orderCode, $content);
        $alt = "Order Confirmation: {$orderCode}\n"
            . "Hi {$customerName}, thank you for ordering from Alva Resto Silog House!\n\n"
            . "Order Type: {$orderTypeLabel}\n"
            . "Payment Method: {$paymentLabel}\n\n"
            . "Items:\n{$rowsText}\n"
            . "Total Amount: {$totalFormatted}\n\n"
            . "Alva Resto Silog House • Rodriguez Street, Brgy. 8, San Jose, Antique";

        return $this->send($customerEmail, $customerName, "Alva Resto Order Confirmation ({$orderCode})", $html, $alt);
    }

    /**
     * @param array<string, mixed> $order
     * @return array{ok: bool, error: ?string}
     */
    public function sendOrderStatusUpdate(array $order, string $newStatus): array
    {
        $orderCode = (string) ($order['order_code'] ?? '');
        $customerName = (string) ($order['customer_name'] ?? 'Valued Customer');
        $customerEmail = (string) ($order['customer_email'] ?? '');
        $statusLabel = ucfirst($newStatus);

        $statusGuidance = match ($newStatus) {
            'preparing' => 'Our kitchen is freshly cooking your order right now.',
            'ready' => 'Your order is ready for pickup or serving at Alva Resto!',
            'completed' => 'Your order has been completed. Salamat for dining with us!',
            'cancelled' => 'Your order has been cancelled. If you have questions, please call 0997 612 3892.',
            default => 'Your order status has been updated.',
        };

        $content = '<h2 style="margin:0 0 10px;color:#2C1A12;font-size:22px;">Order Status Update: ' . e($statusLabel) . '</h2>'
            . '<p style="margin:0 0 14px;color:#4B362B;">Hi ' . e($customerName) . ', your order <strong>' . e($orderCode) . '</strong> is now marked as:</p>'
            . '<div style="display:inline-block;background:#F59E0B;color:#000000;font-weight:800;padding:8px 18px;border-radius:999px;font-size:14px;text-transform:uppercase;margin-bottom:16px;">' . e($statusLabel) . '</div>'
            . '<p style="margin:0 0 12px;color:#4B362B;line-height:1.6;">' . e($statusGuidance) . '</p>'
            . '<p style="margin:0;color:#4B362B;font-size:14px;"><strong>Order Total:</strong> ' . e(format_php($order['total_amount'] ?? 0)) . '</p>';

        $html = $this->wrapBrandTemplate("Order {$orderCode} — {$statusLabel}", $content);
        $alt = "Order Status Update: {$orderCode}\n\n"
            . "Hi {$customerName},\n"
            . "Your order {$orderCode} status is now: {$statusLabel}\n"
            . "{$statusGuidance}\n"
            . 'Total: ' . format_php($order['total_amount'] ?? 0);

        return $this->send($customerEmail, $customerName, "Order {$orderCode} is now {$statusLabel} — Alva Resto", $html, $alt);
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function sendContactInquiry(string $fullname, string $replyToEmail, string $subject, string $message): array
    {
        $recipient = (string) env('SMTP_USER', '');
        $recipientName = (string) env('SMTP_FROM_NAME', 'Alva Resto Silog House');

        $content = '<h2 style="margin:0 0 12px;color:#2C1A12;">New Customer Inquiry</h2>'
            . '<p style="margin:4px 0;"><strong>From:</strong> ' . e($fullname) . ' (' . e($replyToEmail) . ')</p>'
            . '<p style="margin:4px 0 16px;"><strong>Subject:</strong> ' . e($subject) . '</p>'
            . '<div style="background:#FAF5EB;padding:16px;border-radius:12px;white-space:pre-line;">' . e($message) . '</div>';

        $html = $this->wrapBrandTemplate('Customer Inquiry', $content);
        $alt = "New Customer Inquiry\nFrom: {$fullname} ({$replyToEmail})\nSubject: {$subject}\n\n{$message}";

        return $this->send(
            $recipient,
            $recipientName,
            '[Alva Resto Inquiry] ' . $subject,
            $html,
            $alt,
            $replyToEmail,
            $fullname
        );
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function sendPromotionalEmail(string $toEmail, string $toName, string $subject, string $message): array
    {
        $appUrl = rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/');
        $content = '<p style="margin:0 0 12px;color:#D97706;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:1px;">Alva Resto Exclusive Promo</p>'
            . '<h2 style="margin:0 0 14px;color:#2C1A12;font-size:22px;">' . e($subject) . '</h2>'
            . '<p style="margin:0 0 14px;color:#4B362B;">Hi ' . e($toName) . ',</p>'
            . '<div style="background:#FAF5EB;padding:18px;border-radius:14px;border:1px solid #E7DEC8;color:#2C1A12;line-height:1.65;margin-bottom:20px;">'
            . nl2br(e($message))
            . '</div>'
            . '<a href="' . e($appUrl) . '/menu" style="display:inline-block;background:#F59E0B;color:#000000;font-weight:700;text-decoration:none;padding:12px 24px;border-radius:12px;">Order Online Now</a>';

        $html = $this->wrapBrandTemplate($subject, $content);
        $alt = "Hi {$toName},\n\n{$message}\n\nOrder online daily (8:00 AM – 10:00 PM) at {$appUrl}/menu\nAlva Resto Silog House • Rodriguez Street, Brgy. 8, San Jose, Antique";

        return $this->send($toEmail, $toName, $subject, $html, $alt);
    }

    /**
     * Reuse a single SMTP connection (SMTPKeepAlive) when broadcasting promotional emails.
     *
     * @param array<int, array<string, mixed>> $targets
     * @return array{sent: int, failed: int, last_error: ?string}
     */
    public function sendPromotionalBroadcast(array $targets, string $subject, string $message): array
    {
        if (!$this->isConfigured()) {
            return ['sent' => 0, 'failed' => count($targets), 'last_error' => 'SMTP credentials are not configured.'];
        }

        $sent = 0;
        $failed = 0;
        $lastError = null;
        $appUrl = rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/');
        $safeSubject = $this->sanitizeHeader($subject);

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string) env('SMTP_HOST', 'smtp.gmail.com');
            $mail->SMTPAuth = true;
            $mail->SMTPKeepAlive = true;
            $mail->Username = (string) env('SMTP_USER');
            $mail->Password = (string) env('SMTP_PASS');

            $encryption = strtolower((string) env('SMTP_ENCRYPTION', 'tls'));
            $mail->SMTPSecure = $encryption === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) env('SMTP_PORT', '587');
            $mail->Timeout = 5;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $fromEmail = (string) env('SMTP_FROM_EMAIL', (string) env('SMTP_USER'));
            $fromName = $this->sanitizeHeader((string) env('SMTP_FROM_NAME', 'Alva Resto Silog House'));
            $mail->setFrom($fromEmail, $fromName);
            $mail->isHTML(true);
            $mail->Subject = $safeSubject;

            foreach ($targets as $target) {
                $toEmail = (string) ($target['email'] ?? '');
                $toName = (string) ($target['fullname'] ?? 'Valued Customer');
                if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                    $failed++;
                    continue;
                }

                $content = '<p style="margin:0 0 12px;color:#D97706;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:1px;">Alva Resto Exclusive Promo</p>'
                    . '<h2 style="margin:0 0 14px;color:#2C1A12;font-size:22px;">' . e($subject) . '</h2>'
                    . '<p style="margin:0 0 14px;color:#4B362B;">Hi ' . e($toName) . ',</p>'
                    . '<div style="background:#FAF5EB;padding:18px;border-radius:14px;border:1px solid #E7DEC8;color:#2C1A12;line-height:1.65;margin-bottom:20px;">'
                    . nl2br(e($message))
                    . '</div>'
                    . '<a href="' . e($appUrl) . '/menu" style="display:inline-block;background:#F59E0B;color:#000000;font-weight:700;text-decoration:none;padding:12px 24px;border-radius:12px;">Order Online Now</a>';

                $mail->clearAddresses();
                $mail->addAddress($toEmail, $this->sanitizeHeader($toName));
                $mail->Body = $this->wrapBrandTemplate($subject, $content);
                $mail->AltBody = "Hi {$toName},\n\n{$message}\n\nOrder online daily (8:00 AM – 10:00 PM) at {$appUrl}/menu\nAlva Resto Silog House • Rodriguez Street, Brgy. 8, San Jose, Antique";

                try {
                    $mail->send();
                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    $lastError = $e->getMessage();
                    error_log('[AlvaResto Broadcast] ' . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            $failed = max($failed, count($targets) - $sent);
            $lastError = $e->getMessage();
            error_log('[AlvaResto Broadcast Setup] ' . $e->getMessage());
        } finally {
            $mail->smtpClose();
        }

        return ['sent' => $sent, 'failed' => $failed, 'last_error' => $lastError];
    }

    public function wrapBrandTemplate(string $heading, string $innerHtml): string
    {
        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>' . e($heading) . '</title></head>'
            . '<body style="margin:0;padding:24px;background-color:#FAF5EB;font-family:Inter,Arial,sans-serif;color:#2C1A12;">'
            . '<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:20px;overflow:hidden;border:1px solid #E7DEC8;">'
            . '<div style="background:#000000;padding:22px 28px;border-bottom:3px solid #F59E0B;">'
            . '<div style="color:#FFFFFF;font-size:20px;font-weight:800;letter-spacing:0.5px;">ALVA RESTO <span style="color:#F59E0B;">SILOG HOUSE</span></div>'
            . '<div style="color:#D1D5DB;font-size:12px;margin-top:4px;">Rodriguez Street, Brgy. 8, San Jose, Antique • Open Daily: 8:00 AM – 10:00 PM</div>'
            . '</div>'
            . '<div style="padding:28px;">' . $innerHtml . '</div>'
            . '<div style="background:#14110F;color:#9CA3AF;padding:16px 28px;font-size:12px;text-align:center;">'
            . 'Alva Resto Silog House • Phone: 0997 612 3892 • Open Daily: 8:00 AM – 10:00 PM'
            . '</div>'
            . '</div></body></html>';
    }

    private function sanitizeHeader(string $value): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $value));
    }
}
