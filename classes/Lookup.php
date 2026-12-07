<?php
/**
 * Lookup - categories and campus locations (UML: Category, Location).
 * The admin can add or remove entries (FR-11).
 */
class Lookup
{
    private const TABLES = [
        'category' => ['table' => 'categories', 'id' => 'category_id'],
        'location' => ['table' => 'locations',  'id' => 'location_id'],
    ];

    public static function categories(): array
    {
        return Database::get()->query('SELECT category_id AS id, name FROM categories ORDER BY name')->fetchAll();
    }

    public static function locations(): array
    {
        return Database::get()->query('SELECT location_id AS id, name FROM locations ORDER BY name')->fetchAll();
    }

    public static function exists(string $kind, int $id): bool
    {
        $t = self::TABLES[$kind];
        $stmt = Database::get()->prepare("SELECT COUNT(*) FROM {$t['table']} WHERE {$t['id']} = ?");
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Returns an error message, or null when added. */
    public static function add(string $kind, string $name): ?string
    {
        $name = trim($name);
        if (!isset(self::TABLES[$kind])) {
            return 'Unknown list.';
        }
        if ($name === '' || mb_strlen($name) > 60) {
            return 'Name must be 1-60 characters.';
        }
        $t = self::TABLES[$kind];
        $stmt = Database::get()->prepare("SELECT COUNT(*) FROM {$t['table']} WHERE name = ?");
        $stmt->execute([$name]);
        if ((int) $stmt->fetchColumn() > 0) {
            return "\"$name\" already exists.";
        }
        Database::get()->prepare("INSERT INTO {$t['table']} (name) VALUES (?)")->execute([$name]);
        return null;
    }

    /** Returns an error message, or null when deleted. Entries still used by items cannot be deleted. */
    public static function delete(string $kind, int $id): ?string
    {
        if (!isset(self::TABLES[$kind])) {
            return 'Unknown list.';
        }
        $t = self::TABLES[$kind];
        $stmt = Database::get()->prepare("SELECT COUNT(*) FROM items WHERE {$t['id']} = ?");
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'This entry is used by existing items and cannot be deleted.';
        }
        Database::get()->prepare("DELETE FROM {$t['table']} WHERE {$t['id']} = ?")->execute([$id]);
        return null;
    }
}
