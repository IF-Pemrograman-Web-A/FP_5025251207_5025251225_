<?php
declare(strict_types=1);

trait CatalogActions
{
    public static function categories(): never
    {
        $rows = Database::connection()->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
        ApiResponse::json(['categories' => $rows]);
    }

    public static function adminCategories(): never
    {
        self::admin();
        $rows = Database::connection()->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
        ApiResponse::json(['categories' => $rows]);
    }

    public static function createCategory(Request $request): never
    {
        self::admin();
        $data = $request->body();
        $name = self::text($data['name'] ?? '', 'Nama kategori', 80);
        $description = trim((string) ($data['description'] ?? ''));
        try {
            $statement = Database::connection()->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
            $statement->execute([$name, $description === '' ? null : $description]);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                throw new HttpError('Nama kategori sudah digunakan.', 409);
            }
            throw $error;
        }
        ApiResponse::json(['category' => ['id' => (int) Database::connection()->lastInsertId(), 'name' => $name, 'description' => $description === '' ? null : $description]], 201);
    }

    public static function updateCategory(Request $request, int $id): never
    {
        self::admin();
        $data = $request->body();
        $name = self::text($data['name'] ?? '', 'Nama kategori', 80);
        $description = trim((string) ($data['description'] ?? ''));
        try {
            $statement = Database::connection()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
            $statement->execute([$name, $description === '' ? null : $description, $id]);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                throw new HttpError('Nama kategori sudah digunakan.', 409);
            }
            throw $error;
        }
        self::findCategory($id);
        ApiResponse::json(['category' => ['id' => $id, 'name' => $name, 'description' => $description === '' ? null : $description]]);
    }

    public static function deleteCategory(int $id): never
    {
        self::admin();
        self::findCategory($id);
        try {
            $statement = Database::connection()->prepare('DELETE FROM categories WHERE id = ?');
            $statement->execute([$id]);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                throw new HttpError('Kategori masih dipakai oleh produk.', 409);
            }
            throw $error;
        }
        ApiResponse::json(['ok' => true]);
    }

    public static function products(Request $request): never
    {
        $where = [];
        $params = [];
        $query = trim((string) ($request->query['q'] ?? ''));
        if ($query !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }
        if (($request->query['category_id'] ?? '') !== '') {
            $where[] = 'p.category_id = ?';
            $params[] = self::integer($request->query['category_id'], 'Kategori');
        }
        if (($request->query['min_price'] ?? '') !== '') {
            $where[] = 'p.price >= ?';
            $params[] = self::price($request->query['min_price']);
        }
        if (($request->query['max_price'] ?? '') !== '') {
            $where[] = 'p.price <= ?';
            $params[] = self::price($request->query['max_price']);
        }
        $sql = 'SELECT p.id, p.category_id, c.name AS category_name, p.name, p.description, p.price, p.stock, p.image_url FROM products p JOIN categories c ON c.id = p.category_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        ApiResponse::json(['products' => $statement->fetchAll()]);
    }

    public static function adminProducts(): never
    {
        self::admin();
        $rows = Database::connection()->query('SELECT p.id, p.category_id, c.name AS category_name, p.name, p.description, p.price, p.stock, p.image_url FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC, p.id DESC')->fetchAll();
        ApiResponse::json(['products' => $rows]);
    }

    public static function createProduct(Request $request): never
    {
        self::admin();
        $data = $request->body();
        $fields = self::productFields($data);
        $image = self::saveImage($_FILES['image'] ?? null);
        $statement = Database::connection()->prepare('INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)');
        $statement->execute([...$fields, $image]);
        self::productResponse((int) Database::connection()->lastInsertId(), 201);
    }

    public static function updateProduct(Request $request, int $id): never
    {
        self::admin();
        $current = self::findProduct($id);
        $fields = self::productFields($request->body());
        $uploaded = self::saveImage($_FILES['image'] ?? null);
        $image = $uploaded ?? $current['image_url'];
        $statement = Database::connection()->prepare('UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, image_url = ? WHERE id = ?');
        $statement->execute([...$fields, $image, $id]);
        if ($uploaded !== null && $uploaded !== $current['image_url']) {
            self::removeImage($current['image_url']);
        }
        self::productResponse($id);
    }

    public static function deleteProduct(int $id): never
    {
        self::admin();
        $current = self::findProduct($id);
        try {
            $statement = Database::connection()->prepare('DELETE FROM products WHERE id = ?');
            $statement->execute([$id]);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                throw new HttpError('Produk sudah tercatat di keranjang atau pesanan.', 409);
            }
            throw $error;
        }
        self::removeImage($current['image_url']);
        ApiResponse::json(['ok' => true]);
    }

    private static function productFields(array $data): array
    {
        $categoryId = self::integer($data['category_id'] ?? null, 'Kategori');
        $category = Database::connection()->prepare('SELECT 1 FROM categories WHERE id = ?');
        $category->execute([$categoryId]);
        if (!$category->fetchColumn()) throw new HttpError('Kategori tidak ditemukan.');
        return [
            $categoryId,
            self::text($data['name'] ?? '', 'Nama produk', 150),
            trim((string) ($data['description'] ?? '')) ?: null,
            self::price($data['price'] ?? null),
            self::integer($data['stock'] ?? null, 'Stok', true),
        ];
    }

    private static function saveImage(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new HttpError('Gambar gagal diunggah.', 422);
        $max = max(1, (int) Env::get('UPLOAD_MAX_MB', '2')) * 1024 * 1024;
        if (($file['size'] ?? 0) > $max || !is_uploaded_file($file['tmp_name'] ?? '')) throw new HttpError('Ukuran gambar melewati batas atau file tidak valid.', 422);
        $image = @getimagesize($file['tmp_name']);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$image || !isset($types[$mime])) throw new HttpError('Gunakan gambar berformat JPG, PNG, atau WebP.', 422);
        if ($image[0] > 6000 || $image[1] > 6000) throw new HttpError('Dimensi gambar maksimal 6000 × 6000 piksel.', 422);
        $directory = dirname(__DIR__, 2) . '/public/uploads/products';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) throw new HttpError('Folder unggahan belum dapat dibuat.', 500);
        $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) throw new HttpError('Gambar tidak bisa disimpan di server.', 500);
        return '/uploads/products/' . $filename;
    }

    private static function removeImage(?string $url): void
    {
        if (!$url || !str_starts_with($url, '/uploads/products/')) return;
        $path = dirname(__DIR__, 2) . '/public/uploads/products/' . basename($url);
        if (is_file($path)) @unlink($path);
    }

    private static function findCategory(int $id): array
    {
        $query = Database::connection()->prepare('SELECT id, name, description FROM categories WHERE id = ?');
        $query->execute([$id]);
        $row = $query->fetch();
        if (!$row) throw new HttpError('Kategori tidak ditemukan.', 404);
        return $row;
    }

    private static function findProduct(int $id): array
    {
        $query = Database::connection()->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? LIMIT 1');
        $query->execute([$id]);
        $row = $query->fetch();
        if (!$row) throw new HttpError('Produk tidak ditemukan.', 404);
        return $row;
    }

    private static function productResponse(int $id, int $status = 200): never
    {
        $product = self::findProduct($id);
        unset($product['created_at'], $product['updated_at']);
        ApiResponse::json(['product' => $product], $status);
    }
}
