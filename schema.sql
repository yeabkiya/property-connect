CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    -- Only these two roles exist, and the database itself rejects anything else.
    role          ENUM('Buyer', 'Seller') NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE properties (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    location    VARCHAR(255) NOT NULL,
    price       DECIMAL(12,2) NOT NULL,
    age         SMALLINT UNSIGNED NOT NULL,
    floor_plan  VARCHAR(100) NOT NULL,
    bedrooms    TINYINT UNSIGNED NOT NULL,
    bathrooms   TINYINT UNSIGNED NOT NULL,
    garden      BOOLEAN NOT NULL DEFAULT 0,
    parking     BOOLEAN NOT NULL DEFAULT 0,
    proximity   TEXT NULL,
    image_path  VARCHAR(255) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- If a seller account is deleted, their listings go with it.
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
