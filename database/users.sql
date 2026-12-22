CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    user_role ENUM('librarian', 'manager') NOT NULL DEFAULT 'librarian',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);