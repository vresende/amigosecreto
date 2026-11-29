-- Test database used by Pest inside the container (see phpunit.xml: DB_DATABASE is forced to amigosecreto_test).
CREATE DATABASE IF NOT EXISTS amigosecreto_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON amigosecreto_test.* TO 'amigosecreto'@'%';
GRANT ALL PRIVILEGES ON `amigosecreto_test_%`.* TO 'amigosecreto'@'%';
FLUSH PRIVILEGES;
