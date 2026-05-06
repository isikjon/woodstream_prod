-- Миграция: создание таблицы product_category_priorities
-- Дата: 2025-01-15
-- Описание: Таблица для хранения приоритетов товаров в категориях и статусах

-- Проверка существования таблицы перед созданием
CREATE TABLE IF NOT EXISTS product_category_priorities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_product BIGINT UNSIGNED NOT NULL,
    id_category BIGINT UNSIGNED NULL,
    availability INT NOT NULL,
    priority INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY unique_product_category_status (id_product, id_category, availability),
    KEY idx_product (id_product),
    KEY idx_category (id_category),
    KEY idx_availability (availability),
    KEY idx_priority (priority),
    KEY idx_category_availability_priority (id_category, availability, priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Проверка создания таблицы
SELECT 'Table product_category_priorities created successfully' AS status;

