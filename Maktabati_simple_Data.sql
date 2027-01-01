 
USE maktabati_db_test;

-- 1. Admin
INSERT INTO admins
(admin_id, username, password_hash, created_at)
VALUES
(1, 'admin_test', '$2y$10$483yR9oHrY/a3SMC1MF73.jsOFOQ2TINUtoP0FFtBCpBA0K5YhK8S',
 '2026-12-21 10:00:00');


-- 2. Customers
INSERT INTO customers
(customer_id, full_name, phone_number, password_hash, created_at)
VALUES
(1, 'Ahmad Ali', '0790000001',
 '$2y$10$483yR9oHrY/a3SMC1MF73.jsOFOQ2TINUtoP0FFtBCpBA0K5YhK8S', '2026-12-18 10:00:00'),

(2, 'Sara Mohammad', '0790000002',
 '$2y$10$483yR9oHrY/a3SMC1MF73.jsOFOQ2TINUtoP0FFtBCpBA0K5YhK8S', '2026-12-18 11:00:00'),

(3, 'Omar Khaled', '0790000003',
 '$2y$10$483yR9oHrY/a3SMC1MF73.jsOFOQ2TINUtoP0FFtBCpBA0K5YhK8S', '2026-12-19 09:00:00');


-- 3. Products
INSERT INTO products
(product_id, product_name, description, price_jod,
 stock_quantity, image_reference, is_active)
VALUES
(1, 'Python Programming Book', 'Programming textbook',
 15.00, 20, NULL, 1),

(2, 'Notebook', 'University notebook',
 2.50, 50, NULL, 1),

(3, 'Blue Pen', 'Blue ink pen',
 0.75, 100, NULL, 1),

(4, 'Laptop Bag', 'Laptop carrying bag',
 12.00, 15, NULL, 1),

(5, 'USB Flash Drive', '32GB USB drive',
 6.00, 25, NULL, 1),

(6, 'Scientific Calculator', 'University calculator',
 18.00, 10, NULL, 1);


-- 4. Orders
INSERT INTO orders
(order_id, customer_id, order_date, status,
 subtotal_jod, discount_jod, final_total_jod,
 paid_at, completed_at)
VALUES
(1, 1, '2026-12-19 10:00:00', 'completed',
 20.00, 0.00, 20.00,
 '2026-12-19 10:30:00', '2026-12-19 11:00:00'),

(2, 2, '2026-12-20 12:00:00', 'pending',
 12.00, 0.00, 12.00,
 NULL, NULL);


-- 5. Order Items
INSERT INTO order_items
(order_item_id, order_id, product_id, quantity,
 unit_price_jod, line_total_jod)
VALUES
(1, 1, 1, 1, 15.00, 15.00),
(2, 1, 2, 2, 2.50, 5.00),
(3, 2, 4, 1, 12.00, 12.00);


-- 6. Rewards
INSERT INTO rewards
(reward_id, customer_id, threshold_jod,
 discount_percent, discount_cap_jod,
 status, earned_at, redeemed_order_id)
VALUES
(1, 1, 20.00, 10.00, 2.00,
 'available', '2026-12-19 11:00:00', NULL);
