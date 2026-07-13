-- Create Database
CREATE DATABASE IF NOT EXISTS food_ordering_db;
USE food_ordering_db;

-- Drop Tables in proper order to avoid Foreign Key constraint issues
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS foods;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS admins;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. ADMINS TABLE
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. USERS (CUSTOMERS) TABLE
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. CATEGORIES TABLE
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT DEFAULT NULL,
    image_url VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. FOODS (FOOD ITEMS) TABLE
CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image_url VARCHAR(255) DEFAULT NULL,
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ORDERS TABLE
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('Pending', 'Preparing', 'Dispatched', 'Delivered', 'Cancelled') DEFAULT 'Pending',
    delivery_address TEXT NOT NULL,
    delivery_phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. ORDER_ITEMS TABLE
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT DEFAULT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. REVIEWS TABLE
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    food_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. PAYMENTS TABLE
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery',
    status ENUM('Pending', 'Completed', 'Failed', 'Refunded') DEFAULT 'Pending',
    transaction_id VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- INSERT SAMPLE DATA
-- ==========================================

-- Insert Admins (Passwords are hashed 'admin123' using bcrypt: $2y$10$YCo23.RjYwO/mFqVlE6Zye4W0C2w2p2n.c6xYyq1U5uF03zH9kGyC)
INSERT INTO admins (username, email, password, name) VALUES
('admin', 'admin@foodordering.com', '$2y$10$YCo23.RjYwO/mFqVlE6Zye4W0C2w2p2n.c6xYyq1U5uF03zH9kGyC', 'System Administrator');

-- Insert Users/Customers (Passwords are hashed 'customer123' using bcrypt: $2y$10$5Zl49F1gP.t0n0C54784m.y6d8R8UjBpeJqS.d04N6aI8R9n3zD6C)
INSERT INTO users (name, email, password, phone, address) VALUES
('John Doe', 'john@example.com', '$2y$10$5Zl49F1gP.t0n0C54784m.y6d8R8UjBpeJqS.d04N6aI8R9n3zD6C', '+1234567890', '123 Main Street, New York, NY'),
('Jane Smith', 'jane@example.com', '$2y$10$5Zl49F1gP.t0n0C54784m.y6d8R8UjBpeJqS.d04N6aI8R9n3zD6C', '+1987654321', '456 Elm Street, Los Angeles, CA');

-- Insert Categories
INSERT INTO categories (name, description) VALUES
('Burgers', 'Juicy grilled beef, chicken, and vegetarian burgers.'),
('Pizza', 'Wood-fired Italian style pizzas with diverse toppings.'),
('Pasta', 'Fresh, homemade pasta cooked in rich sauces.'),
('Desserts', 'Sweet treats, ice creams, cakes, and waffles.'),
('Beverages', 'Cold drinks, juices, coffee, and milkshakes.');

-- Insert Foods (Placeholder image URLs that we will replace or handle in UI)
INSERT INTO foods (category_id, name, description, price, image_url, is_available) VALUES
(1, 'Classic Cheeseburger', 'Angus beef patty, cheddar cheese, lettuce, tomato, pickles, and our signature burger sauce.', 9.99, 'cheeseburger.jpg', 1),
(1, 'Spicy Chicken Burger', 'Crispy fried chicken breast, spicy mayo, pepper jack cheese, and jalapenos.', 10.49, 'spicy_chicken_burger.jpg', 1),
(2, 'Margherita Pizza', 'Sourdough crust, san marzano tomatoes, fresh mozzarella, fresh basil, and extra virgin olive oil.', 12.99, 'margherita_pizza.jpg', 1),
(2, 'Pepperoni Feast Pizza', 'Classic pizza topped with loads of spicy beef pepperoni, mozzarella, and marinara sauce.', 14.99, 'pepperoni_pizza.jpg', 1),
(3, 'Fettuccine Alfredo', 'Rich creamy Alfredo sauce tossed with parmesan cheese and tender grilled chicken breast.', 13.49, 'fettuccine_alfredo.jpg', 1),
(3, 'Spaghetti Bolognese', 'Al dente spaghetti with a rich, slow-simmered minced beef tomato sauce.', 12.49, 'spaghetti_bolognese.jpg', 1),
(4, 'Chocolate Fudge Lava Cake', 'Warm chocolate cake with a molten liquid chocolate center, served with vanilla ice cream.', 6.99, 'lava_cake.jpg', 1),
(4, 'New York Cheesecake', 'Rich, creamy cheesecake with a graham cracker crust and sweet strawberry sauce.', 7.49, 'cheesecake.jpg', 1),
(5, 'Fresh Lemon Mint Juice', 'Refreshing blended fresh lemon juice with mint leaves and crushed ice.', 3.99, 'lemon_juice.jpg', 1),
(5, 'Iced Caramel Macchiato', 'Espresso combined with vanilla syrup, milk, and ice, topped with a caramel drizzle.', 4.99, 'iced_macchiato.jpg', 1);

-- Insert Orders (Sample history)
INSERT INTO orders (user_id, total_amount, status, delivery_address, delivery_phone) VALUES
(1, 24.97, 'Delivered', '123 Main Street, New York, NY', '+1234567890'),
(2, 17.98, 'Pending', '456 Elm Street, Los Angeles, CA', '+1987654321');

-- Insert Order Items
INSERT INTO order_items (order_id, food_id, quantity, price) VALUES
(1, 1, 2, 9.99), -- 2x Classic Cheeseburger
(1, 10, 1, 4.99), -- 1x Iced Caramel Macchiato
(2, 3, 1, 12.99), -- 1x Margherita Pizza
(2, 9, 1, 4.99); -- 1x Fresh Lemon Mint Juice (price overrides can be done, but we use the catalog price)

-- Insert Reviews
INSERT INTO reviews (user_id, food_id, rating, comment) VALUES
(1, 1, 5, 'Best cheeseburger in town! Super juicy and fresh.'),
(1, 10, 4, 'Great coffee, although a bit too sweet for my taste.'),
(2, 3, 5, 'Loved the thin sourdough crust. Perfect Margherita!');

-- Insert Payments
INSERT INTO payments (order_id, amount, payment_method, status, transaction_id) VALUES
(1, 24.97, 'Credit Card', 'Completed', 'TXN_9876543210'),
(2, 17.98, 'Cash on Delivery', 'Pending', NULL);
