USE myapp_db;

CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name       VARCHAR(50)   NOT NULL,
    email      VARCHAR(255)  NOT NULL,
    age        TINYINT UNSIGNED NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
