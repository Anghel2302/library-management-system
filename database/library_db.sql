-- ============================================================
--  Library Management System - Database
--  Import this file in phpMyAdmin (it creates `library_db`).
--  Default accounts:
--    admin     / admin123      (Administrator)
--    librarian / librarian123  (Librarian)
-- ============================================================

DROP DATABASE IF EXISTS library_db;
CREATE DATABASE library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

-- ---------- System users (people who log in) ----------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  fullname    VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('Admin','Librarian') NOT NULL DEFAULT 'Librarian',
  status      ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Book categories ----------
CREATE TABLE categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------- Books ----------
CREATE TABLE books (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  isbn            VARCHAR(20)  NULL,
  title           VARCHAR(200) NOT NULL,
  author          VARCHAR(150) NOT NULL,
  publisher       VARCHAR(150) NULL,
  year_published  SMALLINT NULL,
  category_id     INT NULL,
  shelf_location  VARCHAR(50)  NULL,
  total_copies    INT NOT NULL DEFAULT 1,
  available       INT NOT NULL DEFAULT 1,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_books_category FOREIGN KEY (category_id)
      REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Members (borrowers) ----------
CREATE TABLE members (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  member_no     VARCHAR(30)  NOT NULL UNIQUE,
  fullname      VARCHAR(100) NOT NULL,
  member_type   ENUM('Student','Faculty','Staff') NOT NULL DEFAULT 'Student',
  course_section VARCHAR(100) NULL,
  contact_no    VARCHAR(20)  NULL,
  email         VARCHAR(100) NULL,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Borrow / return transactions ----------
CREATE TABLE transactions (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  book_id       INT NOT NULL,
  member_id     INT NOT NULL,
  issued_by     INT NULL,
  received_by   INT NULL,
  date_borrowed DATE NOT NULL,
  due_date      DATE NOT NULL,
  date_returned DATE NULL,
  fine          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  fine_paid     TINYINT(1) NOT NULL DEFAULT 0,
  status        ENUM('Borrowed','Returned') NOT NULL DEFAULT 'Borrowed',
  CONSTRAINT fk_tx_book     FOREIGN KEY (book_id)     REFERENCES books(id),
  CONSTRAINT fk_tx_member   FOREIGN KEY (member_id)   REFERENCES members(id),
  CONSTRAINT fk_tx_issued   FOREIGN KEY (issued_by)   REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_tx_received FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Library settings (single row) ----------
CREATE TABLE settings (
  id            INT PRIMARY KEY,
  library_name  VARCHAR(150) NOT NULL,
  loan_days     INT NOT NULL DEFAULT 7,
  fine_per_day  DECIMAL(10,2) NOT NULL DEFAULT 5.00,
  max_books     INT NOT NULL DEFAULT 3
) ENGINE=InnoDB;

-- ============================================================
--  Sample data
-- ============================================================
INSERT INTO settings VALUES (1, 'School Library', 7, 5.00, 3);

INSERT INTO users (fullname, username, password, role) VALUES
('System Administrator', 'admin',     '$2y$10$gCApBvnc.vQrgM7YtJmt/e7DxuJThB4iYcK2kXPEVA4fBXVHNHymC', 'Admin'),
('Maria Santos',         'librarian', '$2y$10$slN2UF1j9GMBCNtVihSHTuO8vVv4hggEXKxPW4gNhOVcFhiyVPJwe', 'Librarian');

INSERT INTO categories (name, description) VALUES
('Information Technology', 'Programming, networking, databases'),
('Mathematics',            'Algebra, calculus, statistics'),
('Science',                'Biology, chemistry, physics'),
('Filipiniana',            'Philippine history, literature and culture'),
('Fiction',                'Novels and short stories'),
('Reference',              'Dictionaries, encyclopedias, almanacs');

INSERT INTO books (isbn, title, author, publisher, year_published, category_id, shelf_location, total_copies, available) VALUES
('9780134685991', 'Effective Java',                         'Joshua Bloch',        'Addison-Wesley', 2018, 1, 'IT-A1', 3, 2),
('9780132350884', 'Clean Code',                             'Robert C. Martin',    'Prentice Hall',  2008, 1, 'IT-A1', 2, 2),
('9781491950357', 'Learning PHP, MySQL & JavaScript',       'Robin Nixon',         'O''Reilly',      2018, 1, 'IT-A2', 4, 3),
('9780073383095', 'Discrete Mathematics and Its Applications','Kenneth Rosen',     'McGraw-Hill',    2018, 2, 'MA-B1', 2, 2),
('9781285741550', 'Calculus: Early Transcendentals',        'James Stewart',       'Cengage',        2015, 2, 'MA-B1', 2, 1),
('9780321775658', 'Campbell Biology',                       'Lisa Urry',           'Pearson',        2016, 3, 'SC-C1', 2, 2),
(NULL, 'Noli Me Tangere',                        'Jose Rizal',          'Various',        1887, 4, 'FI-D1', 5, 5),
(NULL, 'El Filibusterismo',                      'Jose Rizal',          'Various',        1891, 4, 'FI-D1', 5, 4),
('9780061120084', 'To Kill a Mockingbird',                  'Harper Lee',          'HarperCollins',  1960, 5, 'FC-E1', 2, 2),
('9780877798095', 'Merriam-Webster''s Collegiate Dictionary','Merriam-Webster',    'Merriam-Webster',2014, 6, 'RF-F1', 1, 1);

INSERT INTO members (member_no, fullname, member_type, course_section, contact_no, email) VALUES
('2024-00001', 'Juan Dela Cruz',   'Student', 'BSIT 3-A',       '09171234567', 'juan@example.com'),
('2024-00002', 'Ana Reyes',        'Student', 'BSCS 2-B',       '09181234567', 'ana@example.com'),
('2024-00003', 'Mark Villanueva',  'Student', 'BSIT 4-A',       '09191234567', 'mark@example.com'),
('FAC-0001',   'Prof. Liza Garcia','Faculty', 'IT Department',  '09201234567', 'liza@example.com');

-- 4 books currently out (matches the "available" numbers above)
INSERT INTO transactions (book_id, member_id, issued_by, date_borrowed, due_date, status) VALUES
(1, 1, 2, CURDATE() - INTERVAL 3 DAY,  CURDATE() + INTERVAL 4 DAY, 'Borrowed'),
(3, 2, 2, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 3 DAY, 'Borrowed'),
(5, 3, 2, CURDATE() - INTERVAL 2 DAY,  CURDATE() + INTERVAL 5 DAY, 'Borrowed'),
(8, 4, 1, CURDATE() - INTERVAL 12 DAY, CURDATE() - INTERVAL 5 DAY, 'Borrowed');

-- one finished transaction for the history/report pages
INSERT INTO transactions (book_id, member_id, issued_by, received_by, date_borrowed, due_date, date_returned, fine, fine_paid, status) VALUES
(2, 1, 2, 2, CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 13 DAY, CURDATE() - INTERVAL 11 DAY, 10.00, 1, 'Returned');
