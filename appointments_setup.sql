-- Create or update the appointments table
-- Run this SQL in your phpmyadmin or MySQL client

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_ID VARCHAR(255),
    agent_name VARCHAR(255),
    person_name VARCHAR(255) NOT NULL,
    appointment_type VARCHAR(100),
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    location VARCHAR(500),
    status VARCHAR(50) DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_start_datetime (start_datetime),
    INDEX idx_status (status)
);

-- If the table already exists and you want to add missing columns, uncomment and run individually:
-- ALTER TABLE appointments ADD COLUMN person_name VARCHAR(255) NOT NULL;
-- ALTER TABLE appointments ADD COLUMN appointment_type VARCHAR(100);
-- ALTER TABLE appointments ADD COLUMN start_datetime DATETIME NOT NULL;
-- ALTER TABLE appointments ADD COLUMN end_datetime DATETIME NOT NULL;
-- ALTER TABLE appointments ADD COLUMN location VARCHAR(500);
-- ALTER TABLE appointments ADD COLUMN status VARCHAR(50) DEFAULT 'Pending';
-- ALTER TABLE appointments ADD COLUMN notes TEXT;
-- ALTER TABLE appointments ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
-- ALTER TABLE appointments ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
