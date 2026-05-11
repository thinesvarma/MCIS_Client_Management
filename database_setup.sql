-- Create or update the clients table with all required fields
-- Run this SQL in your phpmyadmin or MySQL client

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_ID VARCHAR(255),
    agent_name VARCHAR(255),
    full_name VARCHAR(255) NOT NULL,
    contact_number VARCHAR(20),
    email_address VARCHAR(255),
    date_of_birth DATE,
    occupation VARCHAR(255),
    location VARCHAR(255),
    policy_number VARCHAR(255) NOT NULL UNIQUE,
    plan_name VARCHAR(255),
    premium_amount DECIMAL(10, 2),
    payment_frequency VARCHAR(50),
    next_payment_date DATE,
    renewal_date DATE,
    last_contact_date DATE,
    status VARCHAR(50) DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Message templates table
CREATE TABLE IF NOT EXISTS message_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Prospects table
CREATE TABLE IF NOT EXISTS prospect_clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_ID VARCHAR(255),
    agent_name VARCHAR(255),
    Full_name VARCHAR(255) NOT NULL,
    contact_number VARCHAR(20),
    email_address VARCHAR(255),
    lead_source VARCHAR(100),
    lead_category VARCHAR(50),
    interested_products_services TEXT,
    current_stage VARCHAR(100),
    next_followup_date DATE,
    last_followup_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- If the table already exists and you want to add missing columns, uncomment and run individually:
-- ALTER TABLE clients ADD COLUMN contact_number VARCHAR(20);
-- ALTER TABLE clients ADD COLUMN email_address VARCHAR(255);
-- ALTER TABLE clients ADD COLUMN date_of_birth DATE;
-- ALTER TABLE clients ADD COLUMN occupation VARCHAR(255);
-- ALTER TABLE clients ADD COLUMN location VARCHAR(255);
-- ALTER TABLE clients ADD COLUMN plan_name VARCHAR(255);
-- ALTER TABLE clients ADD COLUMN premium_amount DECIMAL(10, 2);
-- ALTER TABLE clients ADD COLUMN payment_frequency VARCHAR(50);
-- ALTER TABLE clients ADD COLUMN next_payment_date DATE;
-- ALTER TABLE clients ADD COLUMN renewal_date DATE;
-- ALTER TABLE clients ADD COLUMN last_contact_date DATE;
-- ALTER TABLE clients ADD COLUMN notes TEXT;
-- ALTER TABLE clients ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
-- ALTER TABLE clients ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
