<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\View;
use App\Services\MailService;

final class AuthController
{
    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect(Auth::isAdmin() ? '/admin' : '/menu');
        }

        View::render('auth/register', [
            'title' => 'Create Account',
            'description' => 'Create your Alva Resto customer account to order online daily (8:00 AM – 10:00 PM) and track your orders.',
        ], 'layouts/main');
    }

    public function register(): void
    {
        Csrf::requireValid();

        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $_SESSION['_old'] = [
            'fullname' => $fullname,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
        ];

        if (mb_strlen($fullname) < 2 || mb_strlen($fullname) > 120) {
            flash('error', 'Please enter your full name (2–120 characters).');
            redirect('/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            flash('error', 'Please enter a valid email address.');
            redirect('/register');
        }

        if (mb_strlen($phone) > 30) {
            flash('error', 'Phone number must be 30 characters or fewer.');
            redirect('/register');
        }

        if (mb_strlen($password) < 8 || strlen($password) > 72) {
            flash('error', 'Password must be between 8 and 72 characters long.');
            redirect('/register');
        }

        if (!hash_equals($password, $confirmPassword)) {
            flash('error', 'Passwords do not match.');
            redirect('/register');
        }

        $pdo = Database::getConnection();

        // Rate-limit registration per IP (max 5 registrations / 15 minutes)
        $regRateStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE action = 'USER_REGISTER'
               AND ip_address = :ip
               AND created_at >= NOW() - INTERVAL '15 minutes'"
        );
        $regRateStmt->execute([':ip' => client_ip()]);
        if ((int) $regRateStmt->fetchColumn() >= 5) {
            flash('error', 'Too many registration attempts from your network. Please wait 15 minutes.');
            redirect('/register');
        }
        $existsStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $existsStmt->execute([':email' => $email]);
        if ($existsStmt->fetch() !== false) {
            flash('error', 'An account with that email already exists. Please log in.');
            redirect('/register');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insertStmt = $pdo->prepare(
            'INSERT INTO users (fullname, email, phone, address, password_hash, role)
             VALUES (:fullname, :email, :phone, :address, :password_hash, :role)
             RETURNING id'
        );
        try {
            $insertStmt->execute([
                ':fullname' => $fullname,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':address' => $address !== '' ? $address : null,
                ':password_hash' => $hash,
                ':role' => 'customer',
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                flash('error', 'An account with that email already exists. Please log in.');
                redirect('/register');
            }
            throw $e;
        }

        $newUserId = (int) $insertStmt->fetchColumn();
        unset($_SESSION['_old']);

        Logger::log($newUserId, $email, 'USER_REGISTER', 'Customer registered: ' . $fullname);

        $mailResult = (new MailService())->sendWelcomeEmail($email, $fullname);
        if (!$mailResult['ok']) {
            error_log('[AlvaResto Welcome Email Skipped/Failed] ' . ($mailResult['error'] ?? 'unknown'));
        }

        flash('success', 'Account created! Please log in to start ordering.');
        redirect('/login');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect(Auth::isAdmin() ? '/admin' : '/menu');
        }

        View::render('auth/login', [
            'title' => 'Login',
            'description' => 'Log in to your Alva Resto account to place orders and track order history.',
        ], 'layouts/main');
    }

    public function login(): void
    {
        Csrf::requireValid();

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $_SESSION['_old'] = ['email' => $email];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 || $password === '' || strlen($password) > 72) {
            flash('error', 'Please provide both a valid email and password.');
            redirect('/login');
        }

        $pdo = Database::getConnection();

        // Rate-limit failed login attempts (max 5 per IP or email in 15 minutes)
        $rateStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE action = 'LOGIN_FAILED'
               AND (ip_address = :ip OR LOWER(actor_email) = LOWER(:email))
               AND created_at >= NOW() - INTERVAL '15 minutes'"
        );
        $rateStmt->execute([
            ':ip' => client_ip(),
            ':email' => $email,
        ]);
        if ((int) $rateStmt->fetchColumn() >= 5) {
            flash('error', 'Too many failed login attempts. Please wait 15 minutes before trying again.');
            redirect('/login');
        }
        $stmt = $pdo->prepare(
            'SELECT id, fullname, email, phone, address, password_hash, role
             FROM users
             WHERE LOWER(email) = LOWER(:email)
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
            Logger::log(null, $email, 'LOGIN_FAILED', 'Invalid email or password attempt');
            flash('error', 'Invalid email or password.');
            redirect('/login');
        }

        unset($_SESSION['_old']);
        Auth::login($user);

        Logger::log((int) $user['id'], (string) $user['email'], 'USER_LOGIN', 'Logged in with role: ' . (string) $user['role']);
        flash('success', 'Welcome back, ' . (string) $user['fullname'] . '!');

        if (Auth::isAdmin()) {
            redirect('/admin');
        }

        redirect(Auth::pullIntendedUrl('/menu'));
    }

    public function logout(): void
    {
        Csrf::requireValid();

        $user = Auth::user();
        if ($user !== null) {
            Logger::log((int) $user['id'], (string) $user['email'], 'USER_LOGOUT', 'User logged out');
        }

        Auth::logout();
        redirect('/');
    }
}
