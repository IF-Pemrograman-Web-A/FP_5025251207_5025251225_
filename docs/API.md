# Kontrak REST API

Base URL pengembangan: `http://127.0.0.1:8000/api`. Semua respons berupa JSON. Sesi login memakai cookie `duaarah_session`; frontend harus mengirim request dengan credentials/cookie (`fetch(..., { credentials: 'include' })`).

Untuk operasi yang gagal, server mengirim status HTTP yang sesuai dan body seperti `{ "error": "Pesan kesalahan" }`.

## Status

| Method | Endpoint | Akses | Ringkasan |
| --- | --- | --- | --- |
| GET | `/health` | Publik | Status proses API. |

## Autentikasi

| Method | Endpoint | Akses | Ringkasan |
| --- | --- | --- | --- |
| GET | `/auth/me` | Publik | Mengembalikan `{ user: null }` atau user aktif. |
| POST | `/auth/register` | Publik | Daftar pembeli. Body: `name`, `email`, `password` (min. 8 karakter). |
| POST | `/auth/login` | Publik | Body: `email`, `password`. Mengembalikan objek `user`. |
| POST | `/auth/logout` | Sesi | Menghapus sesi login. |

Contoh login:

```json
{ "email": "sadirman@gmail.com", "password": "customer123" }
```

## Katalog dan kategori

| Method | Endpoint | Akses | Ringkasan |
| --- | --- | --- | --- |
| GET | `/categories` | Publik | Semua kategori. |
| GET | `/products` | Publik | Katalog aktif; filter query opsional di bawah. |

Query katalog: `q`, `category_id`, `min_price`, `max_price`. Contoh: `/products?q=americano&category_id=1&min_price=10000&max_price=25000`.

## Keranjang pembeli

Semua endpoint berikut membutuhkan sesi pembeli/admin.

| Method | Endpoint | Body | Ringkasan |
| --- | --- | --- | --- |
| GET | `/cart` | — | Item dan total keranjang. |
| POST | `/cart/items` | `product_id`, `quantity` | Tambah jumlah produk. |
| PATCH | `/cart/items/{id}` | `quantity` | Ubah jumlah. |
| DELETE | `/cart/items/{id}` | — | Hapus item. |

## Pesanan dan simulasi pembayaran

| Method | Endpoint | Akses | Body/ringkasan |
| --- | --- | --- | --- |
| GET | `/orders` | Pembeli | Riwayat pesanan milik pengguna aktif. |
| POST | `/orders/checkout` | Pembeli | `payment_method` (`qris` atau `cash`), `notes` opsional. Membuat pesanan berstatus `pending` / `waiting_payment`. |
| POST | `/orders/{id}/pay` | Pemilik pesanan | Simulasi pembayaran. Mengubah status ke `paid` / `processing` dan mengurangi stok jika cukup. |

Contoh checkout:

```json
{ "payment_method": "qris", "notes": "Es batu sedikit" }
```

## Operasi admin

Semua endpoint `/admin` memerlukan sesi admin.

| Method | Endpoint | Ringkasan |
| --- | --- | --- |
| GET | `/admin/categories` | Daftar kategori untuk panel admin. |
| POST | `/admin/categories` | Tambah kategori: `name`, `description`. |
| PATCH | `/admin/categories/{id}` | Ubah kategori. |
| DELETE | `/admin/categories/{id}` | Arsipkan kategori; produk di dalamnya tidak tampil di katalog publik. |
| POST | `/admin/categories/{id}/restore` | Pulihkan kategori. |
| GET | `/admin/products` | Semua produk, termasuk yang diarsipkan. |
| POST | `/admin/products` | Tambah produk dengan JSON atau multipart/form-data. |
| PATCH | `/admin/products/{id}` | Ubah detail produk dengan JSON. |
| POST | `/admin/products/{id}` | Ubah detail produk dengan multipart/form-data untuk unggah gambar. |
| DELETE | `/admin/products/{id}` | Arsipkan produk dari katalog publik. |
| POST | `/admin/products/{id}/restore` | Pulihkan produk arsip. |
| GET | `/admin/orders` | Daftar semua pesanan. |
| PATCH | `/admin/orders/{id}` | Body `order_status`: `completed` untuk pesanan dibayar, atau `cancelled` untuk pesanan yang belum dibayar. |

Field produk: `category_id`, `name`, `description`, `price`, `stock`, dan file `image` opsional. Upload menerima JPG, PNG, WebP; batas ukuran diatur oleh `UPLOAD_MAX_MB`.

## Respons umum

- Katalog: `{ "products": [...] }`
- Keranjang: `{ "items": [...], "total": "..." }`
- Riwayat/admin: `{ "orders": [...] }`
- Checkout/pembayaran: `{ "order": { ..., "items": [...] } }`
- Login/registrasi: `{ "user": { "id": ..., "name": ..., "email": ..., "role": ... } }`

Harga dan total memakai nilai decimal dari MySQL. Gunakan format rupiah di UI; jangan mengirim kembali hasil format tampilan sebagai nilai kalkulasi.
