-- Run it with: php backend/db/load.php
-- That deletes all data, creates the tables again and loads sample-pack/.
DROP TABLE IF EXISTS job_applications, jobs, user_badges, user_certificates, user_work_fields, users, certificate_standards,
    document_reviews, document_readings, uploads, role_requirements, certificate_types, contractors, work_fields;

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

-- reading holds the AI's result exactly as in the shared data shape in README.md
CREATE TABLE document_readings (
    upload_id VARCHAR(50) PRIMARY KEY,
    reading JSON NOT NULL,
    FOREIGN KEY (upload_id) REFERENCES uploads (upload_id)
);

-- What a person decided about a document. The AI's reading above is never changed.
-- review is {"entered": {"holder_name": "..."}, "confirmed": ["verified_by"], "rejected": null or the reason}
CREATE TABLE document_reviews (
    upload_id VARCHAR(50) PRIMARY KEY,
    review JSON NOT NULL,
    reviewed_at DATETIME NOT NULL,
    FOREIGN KEY (upload_id) REFERENCES uploads (upload_id)
);

-- The only fields of work people can pick. keywords are other words that find the field in a search.
CREATE TABLE work_fields (
    work_field_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    keywords VARCHAR(255) NOT NULL
);

INSERT INTO work_fields (name, keywords) VALUES
    ('Accounting and Finance', 'accountant bookkeeping tax audit banking payroll'),
    ('Administration and Office Support', 'admin assistant secretary receptionist data entry'),
    ('Agriculture and Farming', 'farmer crops livestock'),
    ('Architecture', 'architect building design'),
    ('Art and Illustration', 'artist drawing painter'),
    ('Automotive and Vehicle Repair', 'car mechanic auto garage'),
    ('Beauty and Personal Care', 'hairdresser barber makeup cosmetics'),
    ('Carpentry and Joinery', 'carpenter wood furniture'),
    ('Childcare', 'babysitter nanny kindergarten'),
    ('Cleaning and Facilities', 'cleaner janitor maintenance'),
    ('Construction', 'builder building bricklayer concrete site'),
    ('Customer Service', 'call centre support helpdesk'),
    ('Education and Training', 'teacher tutor trainer school instructor'),
    ('Electrical Work', 'electrician electricity wiring installation'),
    ('Engineering', 'engineer mechanical civil'),
    ('Environment and Waste Management', 'recycling ecology waste'),
    ('Event Management', 'events organizer wedding conference festival'),
    ('Food and Catering', 'cook chef kitchen waiter restaurant hygiene baker'),
    ('Forklift and Plant Operation', 'forklift excavator crane machinery operator'),
    ('Graphic Design', 'designer logo branding illustrator'),
    ('Health and Safety', 'hse first aid fire safety site safety'),
    ('Healthcare', 'nurse doctor medical medicine caregiver'),
    ('Heating, Cooling and Ventilation', 'hvac air conditioning heating technician'),
    ('Hotels and Tourism', 'hospitality hotel travel tour guide'),
    ('Human Resources', 'hr recruitment recruiter hiring'),
    ('Information Technology (IT)', 'tech infotech information technologies computers software developer programmer programming web networks cybersecurity'),
    ('Landscaping and Gardening', 'gardener garden lawn trees'),
    ('Legal Services', 'lawyer law attorney notary'),
    ('Logistics and Warehousing', 'warehouse storage packing supply chain'),
    ('Manufacturing', 'factory production assembly'),
    ('Marketing and Advertising', 'social media seo digital marketing promotion ads'),
    ('Music and Performing Arts', 'musician singer actor dancer dj'),
    ('Painting and Decorating', 'painter walls decorator'),
    ('Photography and Video', 'photographer videographer camera editing film'),
    ('Plumbing', 'plumber pipes water'),
    ('Project Management', 'project manager planning coordinator'),
    ('Quality Testing', 'qa quality control assurance tester inspection'),
    ('Real Estate', 'property realtor agent'),
    ('Retail and Sales', 'shop store cashier salesperson'),
    ('Scaffolding and Work at Height', 'scaffolder rope access roofing'),
    ('Science and Laboratory', 'scientist lab research chemistry biology'),
    ('Security Services', 'guard bouncer security'),
    ('Social Work and Community Support', 'charity volunteer elderly care'),
    ('Sports and Fitness', 'coach gym personal trainer'),
    ('Translation and Interpreting', 'translator interpreter languages'),
    ('Transport and Driving', 'driver delivery truck courier taxi'),
    ('Welding and Metalwork', 'welder metal hot work'),
    ('Writing and Editing', 'writer copywriter editor journalist content');

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    account_type ENUM('contractor', 'vendor', 'volunteer', 'company') NOT NULL,
    name VARCHAR(100) NOT NULL,
    bio VARCHAR(500) NULL,
    photo VARCHAR(255) NULL,
    work_status ENUM('available', 'open_to_offers', 'unavailable') NOT NULL DEFAULT 'available',
    city VARCHAR(100) NULL,
    work_mode ENUM('remote', 'on_site', 'both') NULL,
    terms_accepted_at DATETIME NOT NULL,
    demo TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- At most 3 per user, checked in ProfileService
CREATE TABLE user_work_fields (
    user_id INT NOT NULL,
    work_field_id INT NOT NULL,
    years INT NOT NULL,
    PRIMARY KEY (user_id, work_field_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id),
    FOREIGN KEY (work_field_id) REFERENCES work_fields (work_field_id)
);

-- Certificates that give a badge on the profile
CREATE TABLE certificate_standards (
    standard_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO certificate_standards (name) VALUES
    ('Food Safety'),
    ('HACCP'),
    ('ISO 9001 Quality'),
    ('ISO 14001 Environment'),
    ('ISO 22000 Food Safety Management'),
    ('ISO 27001 Information Security'),
    ('ISO 45001 Health and Safety');

-- Certificates on a profile. checked stays 0 until the certificate check has approved it.
-- shared: other people can open the image. Otherwise only the owner can.
CREATE TABLE user_certificates (
    certificate_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    work_field_id INT NOT NULL,
    standard_id INT NULL,
    file VARCHAR(255) NOT NULL,
    hidden TINYINT(1) NOT NULL DEFAULT 0,
    checked TINYINT(1) NOT NULL DEFAULT 0,
    review_data JSON NULL,
    shared TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (user_id),
    FOREIGN KEY (work_field_id) REFERENCES work_fields (work_field_id),
    FOREIGN KEY (standard_id) REFERENCES certificate_standards (standard_id)
);

-- The badges a user chose to show, such as 'years_on_app' or 'certificate:5'
CREATE TABLE user_badges (
    user_id INT NOT NULL,
    badge VARCHAR(50) NOT NULL,
    position INT NOT NULL,
    PRIMARY KEY (user_id, badge),
    FOREIGN KEY (user_id) REFERENCES users (user_id)
);

-- salary NULL means the company didn't state it. required_certificates is a list of names.
CREATE TABLE jobs (
    job_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description VARCHAR(2000) NOT NULL,
    work_field_id INT NOT NULL,
    work_mode ENUM('remote', 'on_site', 'both') NOT NULL,
    city VARCHAR(100) NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    working_hours VARCHAR(100) NULL,
    salary DECIMAL(10, 2) NULL,
    salary_per ENUM('hour', 'day', 'month', 'job') NULL,
    people_needed INT NOT NULL,
    required_certificates JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (user_id),
    FOREIGN KEY (work_field_id) REFERENCES work_fields (work_field_id)
);

CREATE TABLE job_applications (
    job_id INT NOT NULL,
    user_id INT NOT NULL,
    message VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (job_id, user_id),
    FOREIGN KEY (job_id) REFERENCES jobs (job_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (user_id)
);
