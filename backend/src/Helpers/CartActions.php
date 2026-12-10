<?php
declare(strict_types=1);

trait CartActions
{
    public static function cart(): never
    {
        ApiResponse::json(self::cartData((int) self::user()['id']));
    }

    public static function addCartItem(Request $request): never
    {
        $user = self::user();
        $data = $request->body();
        $productId = self::integer($data['product_id'] ?? null, 'Produk');
        $quantity = self::integer($data['quantity'] ?? 1, 'Jumlah');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('SELECT p.stock FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.archived_at IS NULL AND c.archived_at IS NULL FOR UPDATE');
            $query->execute([$productId]);
            $product = $query->fetch();
            if (!$product) {
                throw new HttpError('Produk tidak ditemukan atau tidak dijual.', 404);
            }
            $currentQuery = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ? FOR UPDATE');
            $currentQuery->execute([$user['id'], $productId]);
            $current = (int) ($currentQuery->fetchColumn() ?: 0);
            if ($current + $quantity > (int) $product['stock']) {
                throw new HttpError('Jumlah melebihi stok yang tersedia.', 409);
            }
            $save = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
            $save->execute([$user['id'], $productId, $current + $quantity]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        ApiResponse::json(self::cartData((int) $user['id']), 201);
    }

    public static function updateCartItem(Request $request, int $id): never
    {
        $user = self::user();
        $quantity = self::integer($request->body()['quantity'] ?? null, 'Jumlah');
        $pdo = Database::connection();
        $update = $pdo->prepare('UPDATE cart_items ci JOIN products p ON p.id = ci.product_id JOIN categories c ON c.id = p.category_id SET ci.quantity = ? WHERE ci.id = ? AND ci.user_id = ? AND p.archived_at IS NULL AND c.archived_at IS NULL AND ? <= p.stock');
        $update->execute([$quantity, $id, $user['id'], $quantity]);
        if ($update->rowCount() === 0) {
            $find = $pdo->prepare('SELECT ci.id, p.stock, p.archived_at, c.archived_at AS category_archived_at FROM cart_items ci JOIN products p ON p.id = ci.product_id JOIN categories c ON c.id = p.category_id WHERE ci.id = ? AND ci.user_id = ?');
            $find->execute([$id, $user['id']]);
            $item = $find->fetch();
            if (!$item) throw new HttpError('Item keranjang tidak ditemukan.', 404);
            if ($item['archived_at'] !== null || $item['category_archived_at'] !== null) throw new HttpError('Produk atau kategorinya sudah tidak dijual.', 409);
            throw new HttpError('Jumlah melebihi stok yang tersedia (' . $item['stock'] . ').', 409);
        }
        ApiResponse::json(self::cartData((int) $user['id']));
    }

    public static function removeCartItem(int $id): never
    {
        $statement = Database::connection()->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
        $statement->execute([$id, self::user()['id']]);
        if ($statement->rowCount() === 0) throw new HttpError('Item keranjang tidak ditemukan.', 404);
        ApiResponse::json(self::cartData((int) self::user()['id']));
    }

    private static function cartData(int $userId): array
    {
        $query = Database::connection()->prepare('SELECT ci.id, ci.product_id, ci.quantity, p.name, p.price, p.stock, p.image_url, p.archived_at, c.archived_at AS category_archived_at FROM cart_items ci JOIN products p ON p.id = ci.product_id JOIN categories c ON c.id = p.category_id WHERE ci.user_id = ? ORDER BY ci.id');
        $query->execute([$userId]);
        $items = $query->fetchAll();
        $total = 0.0;
        foreach ($items as &$item) {
            $item['subtotal'] = number_format((float) $item['price'] * (int) $item['quantity'], 2, '.', '');
            $total += (float) $item['subtotal'];
        }
        unset($item);
        return ['items' => $items, 'total' => number_format($total, 2, '.', '')];
    }
}
