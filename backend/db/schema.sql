-- Running this file again deletes all data and starts clean.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS certtrack CHARACTER SET utf8mb4;
USE certtrack;

DROP TABLE IF EXISTS document_readings, uploads, role_requirements, certificate_types, contractors;

CREATE TABLE contractors (
    contractor_id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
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

CREATE TABLE uploads (
    upload_id VARCHAR(50) PRIMARY KEY,
    contractor_id VARCHAR(50) NOT NULL,
    declared_type VARCHAR(100) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    FOREIGN KEY (contractor_id) REFERENCES contractors (contractor_id)
);

-- reading holds the AI's result exactly as in the shared data shape in Agents.md
CREATE TABLE document_readings (
    upload_id VARCHAR(50) PRIMARY KEY,
    reading JSON NOT NULL,
    FOREIGN KEY (upload_id) REFERENCES uploads (upload_id)
);
