CREATE DATABASE IF NOT EXISTS campusfest_db CHARACTER SET utf8mb4;
USE campusfest_db;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, reg_no VARCHAR(30) UNIQUE, email VARCHAR(150) NOT NULL UNIQUE,
 phone VARCHAR(20), department VARCHAR(80), semester TINYINT, password VARCHAR(255) NOT NULL, role ENUM('admin','student') NOT NULL DEFAULT 'student') ENGINE=InnoDB;
CREATE TABLE categories(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE, fields TEXT NOT NULL) ENGINE=InnoDB;
CREATE TABLE events(id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NOT NULL, title VARCHAR(120) NOT NULL, description TEXT NOT NULL, venue VARCHAR(120) NOT NULL,
 event_date DATE NOT NULL, deadline DATE NOT NULL, capacity INT UNSIGNED NOT NULL, poster VARCHAR(60), start_time TIME NOT NULL DEFAULT '10:00', organizer VARCHAR(100) NOT NULL DEFAULT 'Student Affairs', instructions VARCHAR(500) NOT NULL DEFAULT 'Bring your university ID card.',
 status ENUM('Draft','Published','Registration Open','Registration Closed','Completed','Cancelled') NOT NULL DEFAULT 'Draft',
 INDEX(event_date), FOREIGN KEY(category_id) REFERENCES categories(id)) ENGINE=InnoDB;
CREATE TABLE registrations(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, event_id INT NOT NULL, details TEXT NOT NULL, seats TINYINT UNSIGNED NOT NULL DEFAULT 1,
 status ENUM('Pending','Approved','Rejected','Cancelled','Completed') NOT NULL DEFAULT 'Pending', UNIQUE(user_id,event_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(event_id) REFERENCES events(id)) ENGINE=InnoDB;
INSERT INTO categories(name,fields) VALUES
('Sports Gala','[["sport","Sport","text"],["team","Team name (or Individual)","text"],["members","Team member names","text"]]'),
('Funfair','[["activity","Stall or activity","text"],["extra","Extra tickets (0-5)","number"]]'),
('Annual Dinner','[["meal","Meal preference","text"],["guests","Guest seats (0-5)","number"]]'),
('Convocation','[["degree","Degree","text"],["year","Graduation year","text"],["guests","Guests (0-5)","number"]]'),
('Tech Fest','[["competition","Competition","text"],["project","Project title","text"],["summary","Project summary","text"]]'),
('Cultural Festival','[["act","Performance type","text"],["title","Performance title","text"]]');
INSERT INTO events(category_id,title,description,venue,event_date,deadline,capacity,status) VALUES
(1,'Spring Sports Gala (sample)','Cricket, football and badminton.','Main Ground','2027-03-10','2027-03-01',200,'Registration Open'),
(2,'Campus Funfair (sample)','Food, games and music.','Central Lawn','2027-02-20','2027-02-15',500,'Registration Open'),
(3,'Annual Dinner (sample)','A formal evening.','Grand Hall','2027-04-05','2027-03-25',150,'Registration Open'),
(4,'Convocation 2027 (sample)','Graduation ceremony.','Auditorium','2027-05-15','2027-04-15',300,'Registration Open'),
(5,'Tech Fest (sample)','Coding and project exhibition.','CS Block','2027-03-22','2027-03-12',120,'Registration Open'),
(6,'Cultural Festival (sample)','Performances and competitions.','Open Theatre','2027-04-18','2027-04-08',180,'Registration Open');
CREATE TABLE venues(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, capacity INT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE schedules(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, starts_at DATETIME NOT NULL, venue_id INT, FOREIGN KEY(venue_id) REFERENCES venues(id), event_id INT NOT NULL, FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE announcements(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, body TEXT NOT NULL, published TINYINT NOT NULL DEFAULT 1, event_id INT, FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE notifications(id INT AUTO_INCREMENT PRIMARY KEY, message VARCHAR(255) NOT NULL, is_read TINYINT NOT NULL DEFAULT 0, user_id INT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE attendance(id INT AUTO_INCREMENT PRIMARY KEY, present TINYINT NOT NULL DEFAULT 1, UNIQUE(registration_id), registration_id INT NOT NULL, FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE audit_logs(id INT AUTO_INCREMENT PRIMARY KEY, action VARCHAR(255) NOT NULL, user_id INT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE sports(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, team_size TINYINT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE teams(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, sport_id INT NOT NULL, FOREIGN KEY(sport_id) REFERENCES sports(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE team_members(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, UNIQUE(team_id,name), team_id INT NOT NULL, FOREIGN KEY(team_id) REFERENCES teams(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE matches(id INT AUTO_INCREMENT PRIMARY KEY, starts_at DATETIME NOT NULL, sport_id INT NOT NULL, FOREIGN KEY(sport_id) REFERENCES sports(id) ON DELETE CASCADE, team_a_id INT NOT NULL, FOREIGN KEY(team_a_id) REFERENCES teams(id) ON DELETE CASCADE, team_b_id INT NOT NULL, FOREIGN KEY(team_b_id) REFERENCES teams(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE match_results(id INT AUTO_INCREMENT PRIMARY KEY, score_a INT UNSIGNED NOT NULL, score_b INT UNSIGNED NOT NULL, UNIQUE(match_id), match_id INT NOT NULL, FOREIGN KEY(match_id) REFERENCES matches(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE funfair_stalls(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, type ENUM('Food','Game','Entertainment') NOT NULL, location VARCHAR(80), event_id INT NOT NULL, FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE stall_bookings(id INT AUTO_INCREMENT PRIMARY KEY, applicant VARCHAR(100) NOT NULL, status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', stall_id INT NOT NULL, FOREIGN KEY(stall_id) REFERENCES funfair_stalls(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE ticket_types(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, price DECIMAL(8,2) NOT NULL, quantity INT UNSIGNED NOT NULL, event_id INT NOT NULL, FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE ticket_bookings(id INT AUTO_INCREMENT PRIMARY KEY, quantity INT UNSIGNED NOT NULL, ticket_type_id INT NOT NULL, FOREIGN KEY(ticket_type_id) REFERENCES ticket_types(id) ON DELETE CASCADE, user_id INT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE dinner_bookings(id INT AUTO_INCREMENT PRIMARY KEY, meal VARCHAR(60) NOT NULL, UNIQUE(registration_id), registration_id INT NOT NULL, FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE dinner_guests(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, booking_id INT NOT NULL, FOREIGN KEY(booking_id) REFERENCES dinner_bookings(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE dinner_seats(id INT AUTO_INCREMENT PRIMARY KEY, table_no INT NOT NULL, seat_no INT NOT NULL, booking_id INT, UNIQUE(event_id,table_no,seat_no), FOREIGN KEY(booking_id) REFERENCES dinner_bookings(id) ON DELETE SET NULL, event_id INT NOT NULL, FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE convocation_applications(id INT AUTO_INCREMENT PRIMARY KEY, degree VARCHAR(100) NOT NULL, department VARCHAR(80) NOT NULL, graduation_year YEAR NOT NULL, document VARCHAR(80), status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', UNIQUE(registration_id), registration_id INT NOT NULL, FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE convocation_guests(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, application_id INT NOT NULL, FOREIGN KEY(application_id) REFERENCES convocation_applications(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE convocation_seats(id INT AUTO_INCREMENT PRIMARY KEY, seat VARCHAR(20) NOT NULL UNIQUE, UNIQUE(application_id), application_id INT NOT NULL, FOREIGN KEY(application_id) REFERENCES convocation_applications(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE certificate_records(id INT AUTO_INCREMENT PRIMARY KEY, collected_on DATE, UNIQUE(application_id), application_id INT NOT NULL, FOREIGN KEY(application_id) REFERENCES convocation_applications(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE tech_competitions(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, max_team TINYINT NOT NULL DEFAULT 1, event_id INT NOT NULL, FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE project_submissions(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, description TEXT NOT NULL, image VARCHAR(80), status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', competition_id INT NOT NULL, FOREIGN KEY(competition_id) REFERENCES tech_competitions(id) ON DELETE CASCADE, user_id INT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE judges(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE judging_scores(id INT AUTO_INCREMENT PRIMARY KEY, score TINYINT UNSIGNED NOT NULL, UNIQUE(judge_id,project_id), judge_id INT NOT NULL, FOREIGN KEY(judge_id) REFERENCES judges(id) ON DELETE CASCADE, project_id INT NOT NULL, FOREIGN KEY(project_id) REFERENCES project_submissions(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE cultural_performances(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, type VARCHAR(60) NOT NULL, status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', registration_id INT NOT NULL, FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE cultural_participants(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, performance_id INT NOT NULL, FOREIGN KEY(performance_id) REFERENCES cultural_performances(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE performance_slots(id INT AUTO_INCREMENT PRIMARY KEY, stage VARCHAR(60) NOT NULL, starts_at DATETIME NOT NULL, UNIQUE(stage,starts_at), UNIQUE(performance_id), performance_id INT NOT NULL, FOREIGN KEY(performance_id) REFERENCES cultural_performances(id) ON DELETE CASCADE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
INSERT INTO venues(name,capacity) VALUES('Main Ground (sample)',2000),('Auditorium (sample)',300),('Grand Hall (sample)',150);
INSERT INTO sports(name,team_size) VALUES('Cricket',11),('Football',11),('Basketball',5),('Volleyball',6),('Badminton',2),('Table Tennis',2);
INSERT INTO announcements(title,body,event_id) VALUES('Sample: registrations open','This is demonstration data.',1),('Sample: bring your ID','Carry your university card.',NULL);
INSERT INTO tech_competitions(title,max_team,event_id) VALUES('Coding contest (sample)',3,5);
INSERT INTO ticket_types(name,price,quantity,event_id) VALUES('Standard dinner (sample)',1500,150,3);
INSERT INTO events(category_id,title,description,venue,event_date,deadline,capacity,status) VALUES(1,'Autumn Sports Gala (sample)','Demonstration record.','Main Ground','2026-10-10','2026-10-01',200,'Completed'),(5,'Code Sprint 2026 (sample)','Demonstration record.','CS Block','2026-11-12','2026-11-01',80,'Completed');
ALTER TABLE teams ADD registration_id INT NULL, ADD FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE;
ALTER TABLE ticket_bookings ADD registration_id INT NULL, ADD FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE;
ALTER TABLE project_submissions ADD registration_id INT NULL, ADD FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE;
ALTER TABLE users ADD photo VARCHAR(60) NULL;
UPDATE categories SET fields='[["act","Performance type","text"],["title","Performance title","text"],["participants","Participant names, comma separated","text"]]' WHERE id=6;
INSERT INTO ticket_types(name,price,quantity,event_id) VALUES('Funfair entry (sample)',200,400,2);
ALTER TABLE users ADD active TINYINT NOT NULL DEFAULT 1;
ALTER TABLE performance_slots ADD duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10;
CREATE TABLE login_attempts(id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL, ip VARCHAR(45) NOT NULL, at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(email,ip,at)) ENGINE=InnoDB;
CREATE TABLE seat_allocations(id INT AUTO_INCREMENT PRIMARY KEY, event_id INT NOT NULL, seat_no INT NOT NULL, registration_id INT NOT NULL, UNIQUE(event_id,seat_no), FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE, FOREIGN KEY(registration_id) REFERENCES registrations(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE performance_scores(id INT AUTO_INCREMENT PRIMARY KEY, judge_id INT NOT NULL, performance_id INT NOT NULL, score TINYINT UNSIGNED NOT NULL CHECK(score<=100), UNIQUE(judge_id,performance_id), FOREIGN KEY(judge_id) REFERENCES judges(id) ON DELETE CASCADE, FOREIGN KEY(performance_id) REFERENCES cultural_performances(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE event_gallery(id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, image VARCHAR(60) NOT NULL) ENGINE=InnoDB;
ALTER TABLE stall_bookings ADD user_id INT NULL, ADD UNIQUE(stall_id,user_id), ADD FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE project_submissions ADD document VARCHAR(60), ADD members VARCHAR(300);
ALTER TABLE cultural_performances ADD image VARCHAR(60);
ALTER TABLE tech_competitions ADD criteria VARCHAR(300);
UPDATE categories SET fields='[["competition","Competition","text"],["project","Project title","text"],["summary","Project summary","text"],["members","Team member names, comma separated","text"]]' WHERE id=5;
