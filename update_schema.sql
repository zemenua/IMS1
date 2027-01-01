USE moj_records;

ALTER TABLE legal_materials
    ADD COLUMN IF NOT EXISTS material_type VARCHAR(50) NOT NULL DEFAULT 'Fixed' AFTER title,
    ADD COLUMN IF NOT EXISTS item_source VARCHAR(50) NOT NULL DEFAULT 'From Store' AFTER department,
    MODIFY COLUMN reference_number VARCHAR(100) NULL,
    MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'new';

CREATE TABLE IF NOT EXISTS stock_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    material_id INT NOT NULL,
    item_title VARCHAR(255) NOT NULL,
    action_type ENUM('IN', 'OUT') NOT NULL,
    quantity INT NOT NULL,
    remaining_qty INT NOT NULL,
    recipient_name VARCHAR(150) NULL,
    department VARCHAR(100) NULL,
    remarks TEXT NULL,
    action_by VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;