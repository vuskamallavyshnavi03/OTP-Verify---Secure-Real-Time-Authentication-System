<?php
declare(strict_types=1);
final class Auth {
    public static function user(): ?array {
        if (empty($_SESSION['user_id'])) return null;
        $s = Database::connection()->prepare('SELECT id,name,email,phone,email_verified_at,phone_verified_at FROM users WHERE id=?');
        $s->execute([$_SESSION['user_id']]);
        return $s->fetch() ?: null;
    }
    public static function register(string $name, string $email, string $phone, string $password): int {
        $s = Database::connection()->prepare('INSERT INTO users(name,email,phone,password_hash) VALUES(?,?,?,?)');
        $s->execute([$name,$email,$phone,password_hash($password, PASSWORD_DEFAULT)]);
        return (int)Database::connection()->lastInsertId();
    }
    public static function login(string $email, string $password): bool {
        $s = Database::connection()->prepare('SELECT id,password_hash,email_verified_at FROM users WHERE email=?');
        $s->execute([$email]); $u = $s->fetch();
        if (!$u || !password_verify($password, $u['password_hash']) || empty($u['email_verified_at'])) return false;
        session_regenerate_id(true); $_SESSION['user_id'] = (int)$u['id']; return true;
    }
    public static function logout(): void { $_SESSION = []; session_regenerate_id(true); }
}
