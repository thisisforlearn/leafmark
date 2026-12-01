<?php
declare(strict_types=1);

final class Auth {
    public static function attempt(string $username, string $password): bool {
        $stmt = db()->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) return false;
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        db()->prepare("UPDATE users SET last_login_at=? WHERE id=?")->execute([now_iso(), $user['id']]);
        return true;
    }

    public static function register(string $username, string $password, ?string $email = null): array {
        $username = trim($username);
        if (strlen($username) < 3 || strlen($username) > 32 || !preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
            return [false, 'Username must be 3-32 chars: letters, numbers, _, ., -'];
        }
        if (strlen($password) < 8) return [false, 'Password must be at least 8 characters.'];
        $stmt = db()->prepare("SELECT id FROM users WHERE username=?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) return [false, 'Username already taken.'];
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare("INSERT INTO users(username,email,password_hash,role,created_at,avatar_color) VALUES(?,?,?,?,?,?)");
        $colors = ['#6ee7b7','#93c5fd','#fda4af','#fcd34d','#c4b5fd','#67e8f9'];
        $stmt->execute([$username, $email ?: null, $hash, 'user', now_iso(), $colors[array_rand($colors)]]);
        return [true, 'Account created. Please sign in.'];
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function refresh(): void {
        $u = current_user();
        if (!$u) return;
        $now = time();
        $checked = (int)($_SESSION['user_refreshed_at'] ?? 0);
        if ($now - $checked < 300) return;
        $stmt = db()->prepare("SELECT id,username,email,role,bio,avatar_color,created_at,last_login_at,is_active FROM users WHERE id=?");
        $stmt->execute([$u['id']]);
        $fresh = $stmt->fetch();
        if ($fresh && (int)$fresh['is_active'] === 1) {
            $_SESSION['user'] = $fresh;
            $_SESSION['user_refreshed_at'] = $now;
        } else {
            self::logout();
        }
    }
}
