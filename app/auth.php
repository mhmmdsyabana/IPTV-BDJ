<?php
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
}

function require_auth(): void
{
    if (!is_logged_in()) {
        header('Location: ' . app_url('login.php'));
        exit;
    }
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function attemptLogin(string $username, string $password): bool
{
    $validUsername = defined('APP_USERNAME') ? APP_USERNAME : 'admin';
    $validPassword = defined('APP_PASSWORD') ? APP_PASSWORD : 'iptv123';

    if ($username === $validUsername && $password === $validPassword) {
        $_SESSION['is_logged_in'] = true;
        $_SESSION['username'] = $username;
        return true;
    }

    return false;
}