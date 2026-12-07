-- =====================================================================
--  UniFind - University Lost and Found Management System
--  MySQL 8 database schema + sample data
--  Import in phpMyAdmin (Import tab) or:  mysql -u root -p < unifind.sql
-- =====================================================================

DROP DATABASE IF EXISTS unifind;
CREATE DATABASE unifind CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unifind;

-- ---------------------------------------------------------------------
-- users : students, staff and admins  (UML class: User / Admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone         VARCHAR(30)  NULL,
    role          ENUM('user','admin') NOT NULL DEFAULT 'user',
    is_blocked    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- categories and locations : lookup tables managed by the admin
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE locations (
    location_id INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- items : both lost reports and found items  (UML: Item, LostItem, FoundItem)
-- type = 'lost' or 'found'  (single-table inheritance)
-- ---------------------------------------------------------------------
CREATE TABLE items (
    item_id       INT AUTO_INCREMENT PRIMARY KEY,
    type          ENUM('lost','found') NOT NULL,
    title         VARCHAR(120) NOT NULL,
    description   TEXT         NOT NULL,
    category_id   INT          NOT NULL,
    location_id   INT          NOT NULL,
    event_date    DATE         NOT NULL,          -- date lost or date found
    storage_place VARCHAR(150) NULL,              -- found items: where it is kept now
    status        ENUM('open','claimed','returned','archived') NOT NULL DEFAULT 'open',
    reported_by   INT          NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(category_id),
    CONSTRAINT fk_items_location FOREIGN KEY (location_id) REFERENCES locations(location_id),
    CONSTRAINT fk_items_user     FOREIGN KEY (reported_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_items_search (type, status, category_id, location_id, event_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- photos : up to 3 photos per found item  (UML composition FoundItem *-- Photo)
-- ---------------------------------------------------------------------
CREATE TABLE photos (
    photo_id    INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT          NOT NULL,
    file_path   VARCHAR(255) NOT NULL,
    uploaded_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_photos_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- claims : a user asks to get a found item back  (UML: Claim)
-- one claim per user per item (FR-07)
-- ---------------------------------------------------------------------
CREATE TABLE claims (
    claim_id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id           INT  NOT NULL,
    user_id           INT  NOT NULL,
    proof_description TEXT NOT NULL,
    status            ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note        VARCHAR(255) NULL,
    reviewed_by       INT  NULL,
    submitted_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at       DATETIME NULL,
    CONSTRAINT fk_claims_item  FOREIGN KEY (item_id)     REFERENCES items(item_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_user  FOREIGN KEY (user_id)     REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_admin FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    CONSTRAINT uq_one_claim_per_user UNIQUE (item_id, user_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- notifications : messages shown on the user's dashboard  (UML: Notification)
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT          NOT NULL,
    message         VARCHAR(255) NOT NULL,
    link            VARCHAR(255) NULL,
    is_read         TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- Sample data
-- Demo accounts:   admin@deu.ac.kr   / Admin@123
--                  student@deu.ac.kr / Student@123
--                  finder@deu.ac.kr  / Student@123
-- =====================================================================
INSERT INTO users (name, email, password_hash, phone, role) VALUES
('International Exchange Office', 'admin@deu.ac.kr',   '$2y$10$kBpuuBDqVNG.jrGTTI1D8uHFW3IlLJPp1nlX5GH6EHCwiDEWecnVy', '051-890-1234', 'admin'),
('Mina Park',           'student@deu.ac.kr', '$2y$10$jFb/Ap0JkR9g3jrz./vYiuUJDS7URgj71g6xHueJ8XvUNNLg/XcoC', '010-1111-2222', 'user'),
('Joon Lee',            'finder@deu.ac.kr',  '$2y$10$jFb/Ap0JkR9g3jrz./vYiuUJDS7URgj71g6xHueJ8XvUNNLg/XcoC', '010-3333-4444', 'user');

INSERT INTO categories (name) VALUES
('Electronics'), ('ID Cards & Wallets'), ('Bags'), ('Books & Stationery'),
('Clothing'), ('Keys'), ('Accessories'), ('Other');

INSERT INTO locations (name) VALUES
('Main Library'), ('Student Union'), ('Engineering Building'), ('Science Hall'),
('Cafeteria'), ('Gymnasium'), ('Dormitory'), ('Parking Lot'), ('Other');

INSERT INTO items (type, title, description, category_id, location_id, event_date, storage_place, status, reported_by) VALUES
('found', 'Black Samsung Galaxy phone', 'Black Samsung phone with a clear case, found on a desk on the 3rd floor.', 1, 1, '2026-11-28', 'Library front desk', 'open', 3),
('found', 'Student ID card',            'University student ID card, name starts with K. Found near the vending machines.', 2, 5, '2026-11-29', 'International Exchange Office', 'open', 3),
('found', 'Grey umbrella',              'Grey folding umbrella with a grey loop handle and a yellow sticker on it.', 7, 3, '2026-11-25', 'Engineering Building office', 'open', 1),
('lost',  'Blue backpack',              'Navy blue JanSport backpack with a software engineering textbook and a pencil case inside.', 3, 2, '2026-11-27', NULL, 'open', 2),
('lost',  'Black phone',                'Black Samsung Galaxy with a clear case. Lock screen shows a cat photo.', 1, 1, '2026-11-28', NULL, 'open', 2);
-- Sample photos for the found items. The files themselves are in the uploads/ folder.
INSERT INTO photos (item_id, file_path) VALUES
(1, 'sample_phone.jpg'),
(3, 'sample_umbrella.jpg');
