# Backend DuaArah

REST API PHP tanpa framework eksternal. Semua endpoint memakai prefix `/api`, respons JSON, PDO prepared statements, dan sesi PHP berbasis cookie.

## Konfigurasi

Salin template konfigurasi dari root repository:

```sh
cp backend/.env.example backend/.env
```

Atur kredensial MySQL. `.env` tidak boleh di-commit. `APP_DEBUG=true` hanya untuk pengembangan lokal.

## Menjalankan server lokal

Pastikan `schema.sql` dan `seed.sql` sudah diimpor. Jalankan perintah berikut dari root repository:

```sh
php -S 127.0.0.1:8000 -t backend/public backend/public/index.php
```

Periksa `GET /api/health`. Dokumentasi request ada di `docs/API.md`.

## Struktur

```text
backend/
├── public/                 # Front controller, .htaccess, dan file unggahan
├── routes/api.php          # Pemetaan method dan path REST API
└── src/
    ├── Config/
    │   ├── Database.php     # Koneksi PDO ke MySQL
    │   └── Env.php          # Membaca backend/.env
    └── Helpers/
        ├── Api.php          # ApiController menyatukan action traits
        ├── ApiResponse.php  # Respons JSON dan error HTTP
        ├── Request.php      # Data request dan body JSON
        ├── AuthActions.php  # Registrasi, login, dan sesi
        ├── CatalogActions.php # Katalog, produk, kategori, unggahan
        ├── CartActions.php  # Operasi keranjang
        └── OrderActions.php # Checkout, pembayaran, riwayat
```

Untuk presentasi, jelaskan alurnya begini: `routes/api.php` mencocokkan URL, `ApiController` memakai kelompok action sesuai fitur, lalu `Database.php` mengakses MySQL. `Request.php` membaca input dan `ApiResponse.php` membentuk respons JSON.

File `*Actions.php` memakai PHP trait: kumpulan method per fitur yang dipasang ke `ApiController`. Jadi auth, katalog, keranjang, dan pesanan bisa dijelaskan satu per satu tanpa memenuhi satu file besar.

## Aturan penting

- Endpoint admin perlu sesi dengan `users.role = 'admin'`.
- `POST /api/orders/checkout` membuat pesanan pending dan mengosongkan keranjang.
- `POST /api/orders/{id}/pay` adalah simulasi pembayaran. Perubahan status, waktu bayar, dan pengurangan stok berlangsung dalam satu transaksi MySQL.
- Produk dan kategori yang dihapus admin diarsipkan melalui `archived_at`; baris tetap ada untuk menjaga relasi dan riwayat.
- Gambar disimpan di `backend/public/uploads/products/` dan URL publiknya berbentuk `/uploads/products/{nama-file}`.
