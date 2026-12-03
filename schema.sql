-- ---------------------------------------------------------------------------
-- Contact Manager — database schema
--
-- Import this file in cPanel → phpMyAdmin:
--   1. Select your database in the left sidebar.
--   2. Open the "Import" tab.
--   3. Choose this file and click "Import".
--
-- Works with MySQL 5.7+ / 8.x and MariaDB 10.2+ (standard cPanel stacks).
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS contacts (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100)     NOT NULL,
    email      VARCHAR(190)     NULL DEFAULT NULL,
    phone      VARCHAR(30)      NULL DEFAULT NULL,
    company    VARCHAR(120)     NULL DEFAULT NULL,
    notes      TEXT             NULL DEFAULT NULL,
    created_at TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contacts_name (name),
    KEY idx_contacts_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
