<?php

class Connexion
{
    private static ?PDO $connection = null;

    /**
     * Return the shared application database connection.
     *
     * Settings come from the environment (see .env.example):
     * DB_DSN, DB_USER, DB_PASSWORD.
     */
    public static function init(): PDO
    {
        if (self::$connection === null) {
            self::$connection = self::connect(
                env('DB_DSN', 'sqlite:' . dirname(__DIR__) . '/var/acorp.sqlite'),
                env('DB_USER'),
                env('DB_PASSWORD'),
            );
        }

        return self::$connection;
    }

    /**
     * Open a new PDO connection configured for this application.
     */
    public static function connect(string $dsn, ?string $user = null, ?string $password = null): PDO
    {
        $connection = PDO::connect($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        if ($connection instanceof Pdo\Sqlite) {
            $connection->exec('PRAGMA foreign_keys = ON');
            // PHPAuth uses MySQL's NOW() in a few queries
            $connection->createFunction('NOW', static fn (): string => date('Y-m-d H:i:s'), 0);
        }

        return $connection;
    }
}
