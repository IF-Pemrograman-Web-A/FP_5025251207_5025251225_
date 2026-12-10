<?php
declare(strict_types=1);

trait OrderActions
{
    public static function orders(): never
    {
        ApiResponse::json(['orders' => self::orderList((int) self::user()['id'])]);
    }

    public static function checkout(Request $request): never
    {
        $user = self::user();
        $data = $request->body();
        $payment = (string) ($data['payment_method'] ?? 'qris');
        if (!in_array($payment, ['cash', 'qris'], true)) throw new HttpError('Metode pembayaran tidak valid.');
        $notes = trim((string) ($data['notes'] ?? ''));
        if (mb_strlen($notes) > 255) throw new HttpError('Catatan maksimal 255 karakter.');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('SELECT ci.product_id, ci.quantity, p.price, p.name, p.archived_at, c.archived_at AS category_archived_at FROM cart_items ci JOIN products p ON p.id = ci.product_id JOIN categories c ON c.id = p.category_id WHERE ci.user_id = ? ORDER BY ci.id FOR UPDATE');
            $query->execute([$user['id']]);
            $items = $query->fetchAll();
            if (!$items) throw new HttpError('Keranjang masih kosong.');
            $total = 0.0;
            foreach ($items as $item) {
                if ($item['archived_at'] !== null || $item['category_archived_at'] !== null) {
                    throw new HttpError('Produk ' . $item['name'] . ' sudah tidak dijual. Hapus dari keranjang terlebih dahulu.', 409);
                }
                $total += (float) $item['price'] * (int) $item['quantity'];
            }
            $code = 'DA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $save = $pdo->prepare("INSERT INTO orders (order_code, user_id, total_amount, payment_method, payment_status, order_status, notes) VALUES (?, ?, ?, ?, 'pending', 'waiting_payment', ?)");
            $save->execute([$code, $user['id'], number_format($total, 2, '.', ''), $payment, $notes === '' ? null : $notes]);
            $orderId = (int) $pdo->lastInsertId();
            $saveItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)');
            foreach ($items as $item) {
                $price = number_format((float) $item['price'], 2, '.', '');
                $subtotal = number_format((float) $price * (int) $item['quantity'], 2, '.', '');
                $saveItem->execute([$orderId, $item['product_id'], $item['quantity'], $price, $subtotal]);
            }
            $clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
            $clear->execute([$user['id']]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        ApiResponse::json(['order' => self::order($orderId, (int) $user['id'])], 201);
    }

    public static function payOrder(int $id): never
    {
        $user = self::user();
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('SELECT id, payment_status, order_status FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
            $query->execute([$id, $user['id']]);
            $order = $query->fetch();
            if (!$order) throw new HttpError('Pesanan tidak ditemukan.', 404);
            if ($order['payment_status'] === 'paid') {
                $pdo->commit();
                ApiResponse::json(['order' => self::order($id, (int) $user['id'])]);
            }
            if ($order['payment_status'] !== 'pending' || $order['order_status'] !== 'waiting_payment') {
                throw new HttpError('Pesanan ini tidak menunggu pembayaran.', 409);
            }
            $itemsQuery = $pdo->prepare('SELECT oi.product_id, oi.quantity, p.stock, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.product_id FOR UPDATE');
            $itemsQuery->execute([$id]);
            $items = $itemsQuery->fetchAll();
            foreach ($items as $item) {
                if ((int) $item['stock'] < (int) $item['quantity']) throw new HttpError('Stok ' . $item['name'] . ' tidak cukup. Pesanan belum dibayar.', 409);
            }
            $decrement = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($items as $item) $decrement->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
            $save = $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'processing', paid_at = CURRENT_TIMESTAMP WHERE id = ?");
            $save->execute([$id]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        ApiResponse::json(['order' => self::order($id, (int) $user['id'])]);
    }

    public static function adminOrders(): never
    {
        self::admin();
        ApiResponse::json(['orders' => self::orderList(null)]);
    }

    public static function updateOrder(Request $request, int $id): never
    {
        self::admin();
        $status = (string) ($request->body()['order_status'] ?? '');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('SELECT id, payment_status, order_status FROM orders WHERE id = ? FOR UPDATE');
            $query->execute([$id]);
            $order = $query->fetch();
            if (!$order) throw new HttpError('Pesanan tidak ditemukan.', 404);
            if ($status === 'completed' && $order['payment_status'] === 'paid' && $order['order_status'] === 'processing') {
                $save = $pdo->prepare("UPDATE orders SET order_status = 'completed' WHERE id = ?");
            } elseif ($status === 'cancelled' && $order['payment_status'] === 'pending' && $order['order_status'] === 'waiting_payment') {
                $save = $pdo->prepare("UPDATE orders SET order_status = 'cancelled', payment_status = 'cancelled' WHERE id = ?");
            } else {
                throw new HttpError('Perubahan status pesanan tidak diizinkan.', 409);
            }
            $save->execute([$id]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
        ApiResponse::json(['order' => self::order($id)]);
    }

    private static function order(int $id, ?int $userId = null): array
    {
        $sql = 'SELECT o.id, o.order_code, o.user_id, u.name AS customer_name, o.total_amount, o.payment_method, o.payment_status, o.order_status, o.notes, o.paid_at, o.created_at FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?';
        $params = [$id];
        if ($userId !== null) { $sql .= ' AND o.user_id = ?'; $params[] = $userId; }
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        $order = $query->fetch();
        if (!$order) throw new HttpError('Pesanan tidak ditemukan.', 404);
        $items = Database::connection()->prepare('SELECT oi.product_id, p.name, p.image_url, oi.quantity, oi.unit_price, oi.subtotal FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.id');
        $items->execute([$id]);
        $order['items'] = $items->fetchAll();
        return $order;
    }

    private static function orderList(?int $userId): array
    {
        $sql = 'SELECT o.id, o.order_code, o.user_id, u.name AS customer_name, o.total_amount, o.payment_method, o.payment_status, o.order_status, o.notes, o.paid_at, o.created_at FROM orders o JOIN users u ON u.id = o.user_id';
        $params = [];
        if ($userId !== null) { $sql .= ' WHERE o.user_id = ?'; $params[] = $userId; }
        $sql .= ' ORDER BY o.created_at DESC, o.id DESC';
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        $orders = $query->fetchAll();
        if (!$orders) return [];
        $ids = array_column($orders, 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $itemsQuery = Database::connection()->prepare("SELECT oi.order_id, oi.product_id, p.name, p.image_url, oi.quantity, oi.unit_price, oi.subtotal FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($marks) ORDER BY oi.id");
        $itemsQuery->execute($ids);
        $byOrder = [];
        foreach ($itemsQuery->fetchAll() as $item) $byOrder[$item['order_id']][] = $item;
        foreach ($orders as &$order) $order['items'] = $byOrder[$order['id']] ?? [];
        unset($order);
        return $orders;
    }
}
