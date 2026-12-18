-- Run it with: php backend/db/load.php
-- That deletes all data, creates the tables again and loads sample-pack/.
DROP TABLE IF EXISTS document_readings, uploads, role_requirements, certificate_types, contractors;

CREATE TABLE contractors (
    contractor_id VARCHAR(50) PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    company VARCHAR(255) NULL,
    role VARCHAR(100) NULL,
    start_date DATE NULL
);

CREATE TABLE certificate_types (
    certificate_type VARCHAR(100) PRIMARY KEY,
    category ENUM('safety', 'licence') NOT NULL
);

CREATE TABLE role_requirements (
    role VARCHAR(100) NOT NULL,
    certificate_type VARCHAR(100) NOT NULL,
    PRIMARY KEY (role, certificate_type),
    FOREIGN KEY (certificate_type) REFERENCES certificate_types (certificate_type)
);

-- file is the image's name inside backend/uploads/
CREATE TABLE uploads (
    upload_id VARCHAR(50) PRIMARY KEY,
    contractor_id VARCHAR(50) NOT NULL,
    declared_type VARCHAR(100) NOT NULL,
    file VARCHAR(255) NOT NULL,
    uploaded_at DATETIME NOT NULL,
    FOREIGN KEY (contractor_id) REFERENCES contractors (contractor_id)
);

-- reading holds the AI's result exactly as in the shared data shape in Agents.md
CREATE TABLE document_readings (
    upload_id VARCHAR(50) PRIMARY KEY,
    reading JSON NOT NULL,
    FOREIGN KEY (upload_id) REFERENCES uploads (upload_id)
);
