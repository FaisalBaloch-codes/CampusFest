-- Run once on a phase 2-4 database
USE campusfest_db;
ALTER TABLE teams ADD registration_id INT NULL, ADD FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE;
ALTER TABLE ticket_bookings ADD registration_id INT NULL, ADD FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE;
ALTER TABLE project_submissions ADD registration_id INT NULL, ADD FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE;
ALTER TABLE users ADD photo VARCHAR(60) NULL;
UPDATE categories SET fields='[["act","Performance type","text"],["title","Performance title","text"],["participants","Participant names, comma separated","text"]]' WHERE id=6;
INSERT INTO ticket_types(name,price,quantity,event_id) VALUES('Funfair entry (sample)',200,400,2);
