-- Run once on the previous version's database
USE campusfest_db;
ALTER TABLE users ADD active TINYINT NOT NULL DEFAULT 1;
ALTER TABLE performance_slots ADD duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10;
