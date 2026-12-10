USE db_DuaArah;

INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Fayyadh',  'Akuganteng@gmail.com', '$2y$10$wlfPyiMn65t.QNaq3sYYvOY.MqnIZskDCsSOb9MQKU7QtE.g.hs4O', 'admin'),
(2, 'Kezia',    'Cantiknya@gmail.com',  '$2y$10$wlfPyiMn65t.QNaq3sYYvOY.MqnIZskDCsSOb9MQKU7QtE.g.hs4O', 'admin'),
(3, 'Sadirman', 'sadirman@gmail.com',   '$2y$10$089.0qlxB4rzYGl0nnSoJObq4ZWjCVnWe9trVp9J95yF56IiREuY6', 'customer'),
(4, 'Rizky',    'rizky@gmail.com',      '$2y$10$089.0qlxB4rzYGl0nnSoJObq4ZWjCVnWe9trVp9J95yF56IiREuY6', 'customer');

INSERT INTO categories (id, name, description) VALUES
(1, 'Classic', 'Menu kopi klasik dengan cita rasa yang familiar dan nikmat.'),
(2, 'Crafted', 'Kopi spesial dengan teknik seduh dan bahan pilihan untuk pengalaman unik.'),
(3, 'Kopsu', 'Kopi susu kekinian yang creamy dan manis, cocok untuk para pemula.'),
(4, 'Pastry & Snacks', 'Makanan ringan dan pastry untuk menemani kopi Anda.');

-- Stok produk 5 dan 7 sudah dikurangi sesuai order #1 yang berstatus paid
-- (Kopsu Gula Aren: 60 - 2 = 58, Butter Croissant: 20 - 1 = 19).
-- image_url dibiarkan NULL; isi lewat fitur upload gambar di panel admin.
INSERT INTO products (id, category_id, name, description, price, stock, image_url) VALUES
(1, 1, 'Iced Americano', 'Espresso klasik dengan air dingin yang menyegarkan.', 18000.00, 50, NULL),
(2, 1, 'Hot Long Black', 'Double ristretto panas dengan body seimbang.', 19000.00, 40, NULL),
(3, 2, 'DuaArah Signature Pour Over', 'Seduhan manual spesial dengan aroma floral dan fruity.', 28000.00, 25, NULL),
(4, 2, 'Dirty Matcha Espresso', 'Perpaduan matcha pilihan, susu dingin, dan shot espresso.', 30000.00, 20, NULL),
(5, 3, 'Kopsu Gula Aren DuaArah', 'Kopi susu gula aren andalan dengan rasa creamy yang pas.', 22000.00, 58, NULL),
(6, 3, 'Kopsu Caramel Cream', 'Kopi susu lembut dengan sentuhan karamel manis.', 24000.00, 35, NULL),
(7, 4, 'Butter Croissant', 'Pastry renyah di luar dan lembut di dalam.', 20000.00, 19, NULL),
(8, 4, 'Chocolate Chip Cookie', 'Cookie hangat dengan potongan cokelat melimpah.', 16000.00, 30, NULL),
(9, 4, 'Fudgy Espresso Brownies', 'Brownies cokelat pekat dengan sentuhan espresso.', 24000.00, 22, NULL);

INSERT INTO cart_items (id, user_id, product_id, quantity) VALUES
(1, 3, 5, 2),
(2, 3, 7, 1),
(3, 4, 1, 1);

INSERT INTO orders (id, order_code, user_id, total_amount, payment_method, payment_status, order_status, notes, paid_at) VALUES
(1, 'DA-20261210-001', 3, 64000.00, 'qris', 'paid', 'completed', 'Es batu normal ya', '2026-12-10 13:20:00'),
(2, 'DA-20261210-002', 4, 18000.00, 'cash', 'pending', 'waiting_payment', 'Ambil langsung di kasir', NULL);

INSERT INTO order_items (id, order_id, product_id, quantity, unit_price, subtotal) VALUES
(1, 1, 5, 2, 22000.00, 44000.00),
(2, 1, 7, 1, 20000.00, 20000.00),
(3, 2, 1, 1, 18000.00, 18000.00);