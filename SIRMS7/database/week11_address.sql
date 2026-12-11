
-- database/week11_address.sql
-- Week 11: Permanent address (Dzongkhag -> Gewog -> Village)
-- Run AFTER sirms_schema.sql and sirms_seed.sql.
-- Run this file ONCE.

CREATE TABLE dzongkhags (
    dzongkhag_id INT AUTO_INCREMENT PRIMARY KEY,
    dzongkhag_name VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE gewogs (
    gewog_id INT AUTO_INCREMENT PRIMARY KEY,
    dzongkhag_id INT NOT NULL,
    gewog_name VARCHAR(60) NOT NULL,
    UNIQUE (dzongkhag_id, gewog_name),
    FOREIGN KEY (dzongkhag_id)
        REFERENCES dzongkhags(dzongkhag_id)
);

CREATE TABLE villages (
    village_id INT AUTO_INCREMENT PRIMARY KEY,
    gewog_id INT NOT NULL,
    village_name VARCHAR(60) NOT NULL,
    UNIQUE (gewog_id, village_name),
    FOREIGN KEY (gewog_id)
        REFERENCES gewogs(gewog_id)
);

-- Demo Dzongkhags
INSERT INTO dzongkhags (dzongkhag_name)
VALUES
('Dzongkhag A'),
('Dzongkhag B'),
('Dzongkhag C');

-- Demo Gewogs
INSERT INTO gewogs (dzongkhag_id, gewog_name)
VALUES
(1, 'Gewog A1'),
(1, 'Gewog A2'),
(1, 'Gewog A3'),
(2, 'Gewog B1'),
(2, 'Gewog B2'),
(3, 'Gewog C1'),
(3, 'Gewog C2');

-- Demo Villages
INSERT INTO villages (gewog_id, village_name)
VALUES
(1, 'Village A1-1'),
(1, 'Village A1-2'),
(2, 'Village A2-1'),
(2, 'Village A2-2'),
(3, 'Village A3-1'),
(4, 'Village B1-1'),
(4, 'Village B1-2'),
(4, 'Village B1-3'),
(5, 'Village B2-1'),
(6, 'Village C1-1'),
(6, 'Village C1-2'),
(7, 'Village C2-1');

-- Add the village reference to existing students.
ALTER TABLE students
ADD COLUMN village_id INT NULL;

ALTER TABLE students
ADD FOREIGN KEY (village_id)
REFERENCES villages(village_id);

-- Two sample student addresses
UPDATE students
SET village_id = 1
WHERE student_number = 'T001';

UPDATE students
SET village_id = 6
WHERE student_number = 'T002';
