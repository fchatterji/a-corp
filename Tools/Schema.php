<?php

/**
 * Database schema for the application and for PHPAuth.
 *
 * Works on SQLite (default) and MySQL/MariaDB: only the auto-increment
 * primary key differs between the two.
 */
class Schema
{
    public static function create(PDO $connection): void
    {
        $id = $connection->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY'
            : 'id INTEGER PRIMARY KEY AUTOINCREMENT';

        $tables = [
            // PHPAuth tables
            "CREATE TABLE IF NOT EXISTS users (
                {$id},
                email VARCHAR(100) DEFAULT NULL,
                password VARCHAR(255) DEFAULT NULL,
                isactive TINYINT NOT NULL DEFAULT 0,
                dt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                username VARCHAR(100) DEFAULT NULL
            )",
            "CREATE TABLE IF NOT EXISTS sessions (
                {$id},
                uid INT NOT NULL,
                hash CHAR(40) NOT NULL,
                expiredate DATETIME NOT NULL,
                ip VARCHAR(39) NOT NULL,
                device_id VARCHAR(36) DEFAULT NULL,
                agent VARCHAR(200) NOT NULL,
                cookie_crc CHAR(40) NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS attempts (
                {$id},
                ip CHAR(39) NOT NULL,
                expiredate DATETIME NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS requests (
                {$id},
                uid INT NOT NULL,
                token CHAR(20) NOT NULL,
                expire DATETIME NOT NULL,
                type VARCHAR(20) NOT NULL
            )",

            // application tables
            "CREATE TABLE IF NOT EXISTS organism (
                {$id},
                name VARCHAR(200) NOT NULL,
                logo VARCHAR(500) NOT NULL DEFAULT ''
            )",
            "CREATE TABLE IF NOT EXISTS membership (
                {$id},
                userId INT NOT NULL,
                organismId INT NOT NULL,
                role VARCHAR(20) NOT NULL,
                FOREIGN KEY (organismId) REFERENCES organism (id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS setting (
                {$id},
                setting VARCHAR(100) NOT NULL,
                value VARCHAR(100) DEFAULT NULL,
                organismId INT NOT NULL,
                FOREIGN KEY (organismId) REFERENCES organism (id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS salle (
                {$id},
                name VARCHAR(200) NOT NULL,
                places INT NOT NULL,
                adress VARCHAR(255) NOT NULL DEFAULT '',
                image VARCHAR(500) NOT NULL DEFAULT '',
                organismId INT NOT NULL,
                FOREIGN KEY (organismId) REFERENCES organism (id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS possiblehours (
                {$id},
                hour TIME NOT NULL UNIQUE
            )",
            "CREATE TABLE IF NOT EXISTS reservation (
                {$id},
                salleId INT NOT NULL,
                day DATE NOT NULL,
                startHourId INT NOT NULL,
                endHourId INT NOT NULL,
                numGuests INT NOT NULL,
                userId INT NOT NULL,
                title VARCHAR(200) NOT NULL,
                organismId INT NOT NULL,
                FOREIGN KEY (salleId) REFERENCES salle (id) ON DELETE CASCADE,
                FOREIGN KEY (organismId) REFERENCES organism (id) ON DELETE CASCADE
            )",
        ];

        foreach ($tables as $sql) {
            $connection->exec($sql);
        }
    }

    /**
     * Fill the bookable time slots: every 30 minutes from 08:00 to 19:00.
     */
    public static function seedPossibleHours(PDO $connection): void
    {
        if ((int) $connection->query('SELECT COUNT(*) FROM possiblehours')->fetchColumn() > 0) {
            return;
        }

        $stmt = $connection->prepare('INSERT INTO possiblehours (hour) VALUES (:hour)');
        for ($minutes = 8 * 60; $minutes <= 19 * 60; $minutes += 30) {
            $stmt->execute([':hour' => sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60)]);
        }
    }
}
