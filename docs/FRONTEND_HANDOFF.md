# Handoff frontend

Folder `frontend/` sengaja tidak berisi aplikasi. Anggota tim frontend dapat membuat aplikasi React dari awal dan menggunakan backend yang berjalan di `http://127.0.0.1:8000`.

## Integrasi lokal

Gunakan proxy dev server untuk meneruskan `/api` ke PHP agar cookie sesi tetap satu origin. Proxy `/uploads` juga diperlukan agar foto katalog terlihat saat development. Jika memakai Vite, arahkan keduanya ke `http://127.0.0.1:8000`.

Untuk menyatukan hasil build dengan PHP di production, arahkan output build ke `backend/public/app/`, gunakan base path `/app/`, lalu PHP front controller menyajikan `app/index.html` pada root domain. Folder hasil build tersebut diabaikan Git; deploy bersama backend ke document root `backend/public`.

Untuk request browser, gunakan `credentials: 'include'`. Kirim JSON untuk operasi biasa; untuk tambah/ubah produk dengan gambar, gunakan `FormData` dan field file bernama `image` tanpa mengatur header `Content-Type` sendiri.

## Halaman yang disarankan dari brief T2

- Katalog: foto, nama, harga, stok, kategori, pencarian, filter kategori/rentang harga.
- Keranjang: jumlah item, ubah jumlah, hapus, total, checkout.
- Pesanan pembeli: status pembayaran/status pesanan dan tombol simulasi bayar saat menunggu pembayaran.
- Panel admin: CRUD produk/kategori, upload gambar, lihat pesanan, tandai selesai atau batalkan pesanan unpaid.
- Login/registrasi: peran `customer` dan `admin` dari API.

## Akun lokal seed

Admin: `Akuganteng@gmail.com` / `admin123` atau `Cantiknya@gmail.com` / `admin123`.

Pembeli: `sadirman@gmail.com` / `customer123` atau `rizky@gmail.com` / `customer123`.

Kontrak request dan response lengkap ada di [API.md](API.md).
