-- Data contoh. Password semua akun: password123
USE ecommerce;

INSERT INTO users (name, email, password_hash, role) VALUES
('Admin Toko',  'admin@example.com', '$2y$10$m5YRkSibEoqdQ/OGrUtC7uHoUvRr6cOcxYH.vXSkw5syeSuB2gYkm', 'admin'),
('Budi Pembeli','budi@example.com',  '$2y$10$m5YRkSibEoqdQ/OGrUtC7uHoUvRr6cOcxYH.vXSkw5syeSuB2gYkm', 'buyer'),
('Sari Pembeli','sari@example.com',  '$2y$10$m5YRkSibEoqdQ/OGrUtC7uHoUvRr6cOcxYH.vXSkw5syeSuB2gYkm', 'buyer');

INSERT INTO categories (name) VALUES
('Elektronik'), ('Fashion'), ('Buku'), ('Peralatan Rumah');

INSERT INTO products (category_id, name, description, price, stock, image_path) VALUES
(1, 'Headphone Nirkabel',   'Bluetooth 5.0, baterai 30 jam.',        350000, 25, NULL),
(1, 'Power Bank 10.000 mAh','Dua port USB, pengisian cepat.',        180000, 40, NULL),
(1, 'Keyboard Mekanik',     'Switch blue, layout 87 tombol.',        450000, 15, NULL),
(2, 'Kaos Polos Katun',     'Bahan katun combed 30s, tersedia M-XL.', 75000, 100, NULL),
(2, 'Jaket Hoodie',         'Fleece tebal, nyaman dipakai harian.',  220000, 30, NULL),
(2, 'Tas Ransel Kampus',    'Muat laptop 15 inci, anti air.',        260000, 20, NULL),
(3, 'Pemrograman Web Dasar','Panduan HTML, CSS, JavaScript.',         95000, 50, NULL),
(3, 'Basis Data MySQL',     'Dari SQL dasar sampai optimasi.',       110000, 35, NULL),
(4, 'Lampu Meja LED',       'Tiga mode cahaya, hemat energi.',        85000, 45, NULL),
(4, 'Botol Minum 1 Liter',  'Stainless steel, tahan panas dan dingin.',65000, 60, NULL);
