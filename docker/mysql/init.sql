-- Runs once, when the MySQL data volume is first initialised.
-- The application database and user are created by the image from
-- MYSQL_DATABASE / MYSQL_USER; this adds an isolated database for the
-- automated test suite so tests never touch application data.
CREATE DATABASE IF NOT EXISTS `claims_test`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON `claims_test`.* TO 'claims'@'%';

FLUSH PRIVILEGES;
