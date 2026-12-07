<?php
/**
 * User - students, staff and admins.
 * UML: class User (and its subclass Admin, stored with role = 'admin').
 */
class User
{
    /** Check registration data. Returns a list of error messages (empty = valid). */
    public static function validateRegistration(array $d): array
    {
        $errors = [];
        $name  = trim($d['name'] ?? '');
        $email = strtolower(trim($d['email'] ?? ''));
        $pass  = $d['password'] ?? '';

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Please enter your name (max 100 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid e-mail address.';
        } elseif (!self::isUniversityEmail($email)) {
            $errors[] = 'Use your university e-mail address (@' . ALLOWED_EMAIL_DOMAIN . ').';   // FR-01
        } elseif (self::findByEmail($email)) {
            $errors[] = 'An account with this e-mail already exists.';
        }
        if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
        }
        if ($pass !== ($d['password_confirm'] ?? '')) {
            $errors[] = 'The two passwords do not match.';
        }
        return $errors;
    }

    public static function isUniversityEmail(string $email): bool
    {
        $domain = substr(strrchr($email, '@') ?: '', 1);
        return strcasecmp($domain, ALLOWED_EMAIL_DOMAIN) === 0;
    }

    /** Create the account. Passwords are stored as bcrypt hashes (NFR-01). */
    public static function register(array $d): int
    {
        $sql = 'INSERT INTO users (name, email, password_hash, phone, role, created_at)
                VALUES (?, ?, ?, ?, ?, ?)';
        Database::get()->prepare($sql)->execute([
            trim($d['name']),
            strtolower(trim($d['email'])),
            password_hash($d['password'], PASSWORD_DEFAULT),
            trim($d['phone'] ?? '') ?: null,
            'user',
            date('Y-m-d H:i:s'),
        ]);
        return (int) Database::get()->lastInsertId();
    }

    /**
     * Check e-mail + password. Returns the user row, or a string with the reason it failed.
     */
    public static function attemptLogin(string $email, string $password): array|string
    {
        $user = self::findByEmail(strtolower(trim($email)));
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return 'Wrong e-mail or password.';
        }
        if ((int) $user['is_blocked'] === 1) {
            return 'This account has been blocked. Please contact the International Exchange Office.';
        }
        return $user;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::get()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::get()->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** All users with how many items they reported (admin page). */
    public static function all(): array
    {
        $sql = 'SELECT u.user_id, u.name, u.email, u.phone, u.role, u.is_blocked, u.created_at,
                       (SELECT COUNT(*) FROM items i WHERE i.reported_by = u.user_id) AS item_count
                FROM users u
                ORDER BY u.role, u.name';
        return Database::get()->query($sql)->fetchAll();
    }

    /** Admin: block or unblock an abusive user (FR-11). */
    public static function setBlocked(int $userId, bool $blocked): void
    {
        $stmt = Database::get()->prepare("UPDATE users SET is_blocked = ? WHERE user_id = ? AND role <> 'admin'");
        $stmt->execute([$blocked ? 1 : 0, $userId]);
    }

    public static function adminIds(): array
    {
        return Database::get()->query("SELECT user_id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
    }
}
