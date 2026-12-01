<?php
require_once __DIR__ . '/db.php';

class Auth {
    public static function login(string $email, string $password): bool {
        $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();

            self::logAudit($user['id'], 'login', null, null, 'User logged in');
            return true;
        }
        return false;
    }

    public static function logout(): void {
        if (isset($_SESSION['user_id'])) {
            self::logAudit($_SESSION['user_id'], 'logout', null, null, 'User logged out');
        }
        session_unset();
        session_destroy();
    }

    public static function isLoggedIn(): bool {
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) return false;
        if ((time() - $_SESSION['login_time']) > SESSION_LIFETIME) {
            self::logout();
            return false;
        }
        return true;
    }

    public static function requireRole(string ...$roles): void {
        if (!self::isLoggedIn()) {
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }
        if (!in_array($_SESSION['role'], $roles, true)) {
            header('Location: ' . BASE_URL . 'unauthorized.php');
            exit;
        }
    }

    public static function currentUser(): array {
        return [
            'id'       => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? '',
            'email'    => $_SESSION['email'] ?? '',
            'role'     => $_SESSION['role'] ?? '',
        ];
    }

    public static function logAudit(int $userId, string $action, ?string $table, ?int $targetId, ?string $details = null): void {
        try {
            $stmt = db()->prepare(
                "INSERT INTO audit_log (user_id, action, target_table, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$userId, $action, $table, $targetId, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (Exception $e) {
            // silent fail for audit
        }
    }

    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
