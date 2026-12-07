<?php
/**
 * Database - one shared PDO connection per request (Singleton pattern).
 * All SQL in the project uses prepared statements through this connection,
 * which protects against SQL injection (NFR-01).
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $user = str_starts_with(DB_DSN, 'sqlite') ? null : DB_USER;
            $pass = str_starts_with(DB_DSN, 'sqlite') ? null : DB_PASS;
            self::$pdo = new PDO(DB_DSN, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Used by the automated tests to plug in a test database. */
    public static function setConnection(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    private function __construct() {}
}
