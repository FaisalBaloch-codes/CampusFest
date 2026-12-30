-- Run once on the previous version's database
USE campusfest_db;
CREATE TABLE login_attempts(id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL, ip VARCHAR(45) NOT NULL, at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(email,ip,at)) ENGINE=InnoDB;
CREATE TABLE seat_allocations(id INT AUTO_INCREMENT PRIMARY KEY, event_id INT NOT NULL, seat_no INT NOT NULL, registration_id INT NOT NULL, UNIQUE(event_id,seat_no), FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE performance_scores(id INT AUTO_INCREMENT PRIMARY KEY, judge_id INT NOT NULL, performance_id INT NOT NULL, score TINYINT UNSIGNED NOT NULL CHECK(score<=100), UNIQUE(judge_id,performance_id), FOREIGN KEY(judge_id) REFERENCES judges(id) ON DELETE CASCADE, FOREIGN KEY(performance_id) REFERENCES cultural_performances(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE event_gallery(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, image VARCHAR(60) NOT NULL) ENGINE=InnoDB;
ALTER TABLE stall_bookings ADD user_id INT NULL, ADD UNIQUE(stall_id,user_id), ADD FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE project_submissions ADD document VARCHAR(60), ADD members VARCHAR(300);
ALTER TABLE cultural_performances ADD image VARCHAR(60);
ALTER TABLE tech_competitions ADD criteria VARCHAR(300);
UPDATE categories SET fields='[["competition","Competition","text"],["project","Project title","text"],["summary","Project summary","text"],["members","Team member names, comma separated","text"]]' WHERE id=5;
