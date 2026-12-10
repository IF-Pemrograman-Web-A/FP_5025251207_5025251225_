<?php
declare(strict_types=1);

trait AuthActions
{
    public static function health(): never
    {
        ApiResponse::json(['status' => 'ok', 'app' => 'DuaArah']);
    }

    public static function authMe(): never
    {
        ApiResponse::json(['user' => empty($_SESSION['user_id']) ? null : self::user()]);
    }

    public static function register(Request $request): never
    {
        $data = $request->body();
        $name = self::text($data['name'] ?? '', 'Nama', 100);
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new HttpError('Alamat email tidak valid.');
        }
        if (mb_strlen($password) < 8) {
            throw new HttpError('Kata sandi minimal 8 karakter.');
        }
        $pdo = Database::connection();
        try {
            $statement = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                throw new HttpError('Email sudah terdaftar.', 409);
            }
            throw $error;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
        ApiResponse::json(['user' => self::user()], 201);
    }

    public static function login(Request $request): never
    {
        $data = $request->body();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $statement = Database::connection()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new HttpError('Email atau kata sandi tidak cocok.', 401);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        unset($user['password_hash']);
        ApiResponse::json(['user' => $user]);
    }

    public static function logout(): never
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        ApiResponse::json(['ok' => true]);
    }
}
