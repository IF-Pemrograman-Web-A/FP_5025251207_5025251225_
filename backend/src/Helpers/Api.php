<?php
declare(strict_types=1);

final class ApiController
{
    use AuthActions;
    use CatalogActions;
    use CartActions;
    use OrderActions;

    private static function user(): array
    {
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id < 1) throw new HttpError('Silakan masuk terlebih dahulu.', 401);
        $query = Database::connection()->prepare('SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1');
        $query->execute([$id]);
        $user = $query->fetch();
        if (!$user) {
            session_destroy();
            throw new HttpError('Sesi tidak berlaku. Silakan masuk kembali.', 401);
        }
        return $user;
    }

    private static function admin(): array
    {
        $user = self::user();
        if ($user['role'] !== 'admin') throw new HttpError('Aksi ini hanya tersedia untuk admin.', 403);
        return $user;
    }

    private static function text(mixed $value, string $label, int $max): string
    {
        $value = trim((string) $value);
        if ($value === '' || mb_strlen($value) > $max) throw new HttpError($label . ' wajib diisi (maksimal ' . $max . ' karakter).');
        return $value;
    }

    private static function integer(mixed $value, string $label, bool $zeroAllowed = false): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || $number < ($zeroAllowed ? 0 : 1)) throw new HttpError($label . ' tidak valid.');
        return $number;
    }

    private static function price(mixed $value): string
    {
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 9999999999.99) throw new HttpError('Harga harus berupa angka positif.');
        return number_format((float) $value, 2, '.', '');
    }
}
