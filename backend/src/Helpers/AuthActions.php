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

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new HttpError('Alamat email tidak valid.');
        }

        $password = (string) ($data['password'] ?? '');
        if (strlen($password) < 8) {
            throw new HttpError('Password minimal 8 karakter.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $pdo = Database::connection();
        try {
            $statement = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
            $statement->execute([$name, $email, $hash]);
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

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new HttpError('Email atau password salah.', 401);
        }

        $statement = Database::connection()->prepare('SELECT id, name, email, role, password_hash FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();

        // Pesan sama untuk email tidak ada dan password salah, agar email tidak bisa ditebak
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            throw new HttpError('Email atau password salah.', 401);
        }

        unset($user['password_hash']); // jangan kirim hash ke browser

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];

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