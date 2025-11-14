<?php
namespace Backend;

class SessionManager
{
    private static string $sessionName = 'tastepoint_session';

    public static function configure(string $sessionName): void
    {
        self::$sessionName = $sessionName;
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(self::$sessionName);
            session_start();
        }
    }

    public static function login(array $admin): void
    {
        self::start();
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'] ?? 'admin';
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(): void
    {
        self::start();
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index.php');
            exit;
        }
    }

    public static function user(): ?array
    {
        self::start();
        if (!isset($_SESSION['admin_id'])) {
            return null;
        }

        return [
            'id' => (int) $_SESSION['admin_id'],
            'username' => (string) ($_SESSION['admin_username'] ?? 'admin')
        ];
    }
}
