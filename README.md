# FP_5025251207_5025251225_DuaArah


## Endpoint

Semua endpoint menggunakan prefix `/api`. Daftar method, akses, body request, dan contoh tersedia di [docs/API.md](docs/API.md). ERD tersedia sebagai [docs/ERD.png](docs/ERD.png).

## Cara Menjalankan

Buat database dan impor schema serta seed dari root repository:

```sh
mysql -u root -p < database/schema.sql
mysql -u root -p db_DuaArah < database/seed.sql
```

`schema.sql` sudah mencakup kolom `archived_at` pada produk dan kategori. Jika database sudah dibuat dari schema versi sebelumnya, jalankan perintah `ALTER TABLE` berikut satu kali sebelum menjalankan backend:

```sql
ALTER TABLE categories ADD COLUMN archived_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_categories_archived_at (archived_at);
ALTER TABLE products ADD COLUMN archived_at TIMESTAMP NULL DEFAULT NULL, ADD INDEX idx_products_archived_at (archived_at);
```

Salin konfigurasi backend, isi kredensial MySQL di `backend/.env`, lalu mulai server:

```sh
cp backend/.env.example backend/.env
php -S 127.0.0.1:8000 -t backend/public backend/public/index.php
```

Periksa `http://127.0.0.1:8000/api/health`. Panduan tambahan ada di [backend/README.md](backend/README.md).

Akun seed untuk demo lokal:

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | `Akuganteng@gmail.com` atau `Cantiknya@gmail.com` | `admin123` |
| Pembeli | `sadirman@gmail.com` atau `rizky@gmail.com` | `customer123` |
