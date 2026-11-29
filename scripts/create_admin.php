<?php

declare(strict_types=1);

use App\Config\Database;
use App\Core\Logger;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI access only.\n");
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

/**
 * Parse --key=value options from argv.
 *
 * @param array<int, string> $argv
 * @return array<string, string>
 */
function parseCliArgs(array $argv): array
{
    $args = [];
    foreach (array_slice($argv, 1) as $arg) {
        if (str_starts_with($arg, '--') && str_contains($arg, '=')) {
            [$key, $val] = explode('=', substr($arg, 2), 2);
            $args[trim($key)] = trim($val);
        }
    }
    return $args;
}

function promptLine(string $label, string $default = ''): string
{
    $suffix = $default !== '' ? " [{$default}]" : '';
    echo "{$label}{$suffix}: ";
    $line = fgets(STDIN);
    if ($line === false) {
        return $default;
    }
    $trimmed = trim($line);
    return $trimmed !== '' ? $trimmed : $default;
}

$args = parseCliArgs($argv ?? []);

$fullname = $args['name'] ?? promptLine('Admin Full Name', 'Alva Resto Admin');
$email = strtolower($args['email'] ?? promptLine('Admin Email'));
$phone = $args['phone'] ?? promptLine('Phone Number (optional)', '09976123892');
$password = $args['password'] ?? promptLine('Admin Password (min 8 chars)');

if ($fullname === '' || mb_strlen($fullname) < 2) {
    fwrite(STDERR, "Error: Full name must be at least 2 characters.\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: Invalid email address.\n");
    exit(1);
}

if (mb_strlen($password) < 8) {
    fwrite(STDERR, "Error: Password must be at least 8 characters long.\n");
    exit(1);
}

if (!Database::isConfigured()) {
    fwrite(STDERR, "Error: DATABASE_URL is not configured in .env.\n");
    exit(1);
}

try {
    $pdo = Database::getConnection();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $checkStmt = $pdo->prepare('SELECT id, role FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    $existing = $checkStmt->fetch();

    if ($existing !== false) {
        $userId = (int) $existing['id'];
        $updateStmt = $pdo->prepare(
            'UPDATE users
             SET fullname = :fullname,
                 phone = :phone,
                 password_hash = :password_hash,
                 role = :role
             WHERE id = :id'
        );
        $updateStmt->execute([
            ':fullname' => $fullname,
            ':phone' => $phone !== '' ? $phone : null,
            ':password_hash' => $hash,
            ':role' => 'admin',
            ':id' => $userId,
        ]);
        Logger::log($userId, $email, 'ADMIN_UPDATED', 'Admin account updated/promoted via CLI script');
        echo "Updated existing user #{$userId} ({$email}) with role 'admin'.\n";
    } else {
        $insertStmt = $pdo->prepare(
            'INSERT INTO users (fullname, email, phone, password_hash, role)
             VALUES (:fullname, :email, :phone, :password_hash, :role)
             RETURNING id'
        );
        $insertStmt->execute([
            ':fullname' => $fullname,
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':password_hash' => $hash,
            ':role' => 'admin',
        ]);
        $userId = (int) $insertStmt->fetchColumn();
        Logger::log($userId, $email, 'ADMIN_CREATED', 'Admin account created via CLI script');
        echo "Created new admin user #{$userId} ({$email}).\n";
    }
} catch (\Throwable $e) {
    fwrite(STDERR, 'Database error: ' . $e->getMessage() . "\n");
    exit(1);
}
