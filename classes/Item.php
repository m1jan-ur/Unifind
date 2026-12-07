<?php
/**
 * Item - a lost report or a found item.
 * UML: abstract class Item with subclasses LostItem and FoundItem.
 * In the database both live in one table "items" with a column type = 'lost' | 'found'.
 */
class Item
{
    public const TYPES    = ['lost', 'found'];
    public const STATUSES = ['open', 'claimed', 'returned', 'archived'];

    /** Columns every item query selects (item + category, location, reporter and first photo). */
    private const SELECT = "SELECT i.*, c.name AS category, l.name AS location,
                u.name AS reporter_name, u.email AS reporter_email, u.phone AS reporter_phone,
                (SELECT p.file_path FROM photos p WHERE p.item_id = i.item_id ORDER BY p.photo_id LIMIT 1) AS photo
            FROM items i
            JOIN categories c ON c.category_id = i.category_id
            JOIN locations  l ON l.location_id = i.location_id
            JOIN users      u ON u.user_id     = i.reported_by";

    /** Validate the report form. Returns error messages (empty = valid). */
    public static function validate(array $d, string $type): array
    {
        $errors = [];
        if (!in_array($type, self::TYPES, true)) {
            $errors[] = 'Unknown report type.';
        }
        $title = trim($d['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 120) {
            $errors[] = 'Title is required (max 120 characters).';
        }
        if (mb_strlen(trim($d['description'] ?? '')) < 10) {
            $errors[] = 'Please describe the item in at least 10 characters.';
        }
        if (!Lookup::exists('category', (int) ($d['category_id'] ?? 0))) {
            $errors[] = 'Please choose a category.';
        }
        if (!Lookup::exists('location', (int) ($d['location_id'] ?? 0))) {
            $errors[] = 'Please choose a location.';
        }
        $date = DateTime::createFromFormat('Y-m-d', $d['event_date'] ?? '');
        if (!$date || $date->format('Y-m-d') !== ($d['event_date'] ?? '')) {
            $errors[] = 'Please enter a valid date.';
        } elseif ($date > new DateTime('today 23:59:59')) {
            $errors[] = 'The date cannot be in the future.';
        }
        return $errors;
    }

    /** FR-03 / FR-04: create a lost report or a found item. Returns the new item id. */
    public static function create(array $d, string $type, int $userId): int
    {
        $sql = 'INSERT INTO items (type, title, description, category_id, location_id, event_date,
                                   storage_place, status, reported_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        Database::get()->prepare($sql)->execute([
            $type,
            trim($d['title']),
            trim($d['description']),
            (int) $d['category_id'],
            (int) $d['location_id'],
            $d['event_date'],
            $type === 'found' ? (trim($d['storage_place'] ?? '') ?: null) : null,
            'open',
            $userId,
            date('Y-m-d H:i:s'),
        ]);
        return (int) Database::get()->lastInsertId();
    }

    /** FR-03: the owner edits their report. */
    public static function update(int $itemId, array $d): void
    {
        $sql = 'UPDATE items SET title = ?, description = ?, category_id = ?, location_id = ?,
                       event_date = ?, storage_place = ?
                WHERE item_id = ?';
        Database::get()->prepare($sql)->execute([
            trim($d['title']),
            trim($d['description']),
            (int) $d['category_id'],
            (int) $d['location_id'],
            $d['event_date'],
            trim($d['storage_place'] ?? '') ?: null,
            $itemId,
        ]);
    }

    /** Delete an item, its photos (files too), claims are removed by ON DELETE CASCADE. */
    public static function delete(int $itemId): void
    {
        foreach (self::photos($itemId) as $photo) {
            $file = UPLOAD_DIR . basename($photo['file_path']);
            if (is_file($file)) {
                unlink($file);
            }
        }
        $pdo = Database::get();
        $pdo->prepare('DELETE FROM photos WHERE item_id = ?')->execute([$itemId]);
        $pdo->prepare('DELETE FROM claims WHERE item_id = ?')->execute([$itemId]);
        $pdo->prepare('DELETE FROM items  WHERE item_id = ?')->execute([$itemId]);
    }

    public static function find(int $itemId): ?array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE i.item_id = ?');
        $stmt->execute([$itemId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * FR-05: search by keyword, type, category, location and date range.
     * $c keys: q, type, category_id, location_id, date_from, date_to, status
     */
    public static function search(array $c, int $limit = ITEMS_PER_PAGE, int $offset = 0): array
    {
        [$where, $params] = self::buildWhere($c);
        $sql = self::SELECT . " WHERE $where ORDER BY i.event_date DESC, i.item_id DESC LIMIT $limit OFFSET $offset";
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countSearch(array $c): int
    {
        [$where, $params] = self::buildWhere($c);
        $stmt = Database::get()->prepare("SELECT COUNT(*) FROM items i WHERE $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Builds the WHERE clause. Only placeholders are used for user input. */
    private static function buildWhere(array $c): array
    {
        $where  = [];
        $params = [];

        $statuses = $c['status'] ?? ['open', 'claimed'];
        $where[]  = 'i.status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
        array_push($params, ...$statuses);

        if (!empty($c['q'])) {
            $where[]  = '(i.title LIKE ? OR i.description LIKE ?)';
            $like     = '%' . $c['q'] . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if (!empty($c['type']) && in_array($c['type'], self::TYPES, true)) {
            $where[]  = 'i.type = ?';
            $params[] = $c['type'];
        }
        if (!empty($c['category_id'])) {
            $where[]  = 'i.category_id = ?';
            $params[] = (int) $c['category_id'];
        }
        if (!empty($c['location_id'])) {
            $where[]  = 'i.location_id = ?';
            $params[] = (int) $c['location_id'];
        }
        if (!empty($c['date_from'])) {
            $where[]  = 'i.event_date >= ?';
            $params[] = $c['date_from'];
        }
        if (!empty($c['date_to'])) {
            $where[]  = 'i.event_date <= ?';
            $params[] = $c['date_to'];
        }
        return [implode(' AND ', $where), $params];
    }

    public static function recent(string $type, int $limit = 6): array
    {
        return self::search(['type' => $type], $limit, 0);
    }

    public static function byUser(int $userId): array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE i.reported_by = ? ORDER BY i.created_at DESC, i.item_id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Admin: every item, newest first, optionally filtered by status. */
    public static function all(?string $status = null): array
    {
        if ($status && in_array($status, self::STATUSES, true)) {
            $stmt = Database::get()->prepare(self::SELECT . ' WHERE i.status = ? ORDER BY i.item_id DESC');
            $stmt->execute([$status]);
            return $stmt->fetchAll();
        }
        return Database::get()->query(self::SELECT . ' ORDER BY i.item_id DESC')->fetchAll();
    }

    /**
     * FR-06: possible matches = items of the opposite type, same category and location,
     * dated within MATCH_DAYS days of each other, still open or claimed.
     */
    public static function findMatches(array $item): array
    {
        $opposite = $item['type'] === 'lost' ? 'found' : 'lost';
        $from = date('Y-m-d', strtotime($item['event_date'] . ' -' . MATCH_DAYS . ' days'));
        $to   = date('Y-m-d', strtotime($item['event_date'] . ' +' . MATCH_DAYS . ' days'));

        $sql = self::SELECT . " WHERE i.type = ? AND i.category_id = ? AND i.location_id = ?
                 AND i.event_date BETWEEN ? AND ? AND i.status IN ('open','claimed')
                 AND i.reported_by <> ? AND i.item_id <> ?
                 ORDER BY i.event_date DESC";
        $stmt = Database::get()->prepare($sql);
        $stmt->execute([$opposite, $item['category_id'], $item['location_id'], $from, $to,
                        $item['reported_by'], $item['item_id']]);
        return $stmt->fetchAll();
    }

    public static function setStatus(int $itemId, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException("Unknown status $status");
        }
        Database::get()->prepare('UPDATE items SET status = ? WHERE item_id = ?')->execute([$status, $itemId]);
    }

    /** FR-09: archive open items older than ARCHIVE_DAYS. Returns how many were archived. */
    public static function archiveOld(int $days = ARCHIVE_DAYS): int
    {
        $cutoff = date('Y-m-d', strtotime("-$days days"));
        $stmt = Database::get()->prepare("UPDATE items SET status = 'archived' WHERE status = 'open' AND event_date < ?");
        $stmt->execute([$cutoff]);
        return $stmt->rowCount();
    }

    /** Numbers for the admin dashboard. */
    public static function stats(): array
    {
        $pdo = Database::get();
        return [
            'lost'     => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'lost'  AND status IN ('open','claimed')")->fetchColumn(),
            'found'    => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE type = 'found' AND status IN ('open','claimed')")->fetchColumn(),
            'returned' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn(),
            'pending'  => (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status = 'pending'")->fetchColumn(),
            'users'    => (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        ];
    }

    // ---------------- Photos (UML: FoundItem 1 *-- 0..3 Photo) ----------------

    public static function photos(int $itemId): array
    {
        $stmt = Database::get()->prepare('SELECT * FROM photos WHERE item_id = ? ORDER BY photo_id');
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    public static function addPhoto(int $itemId, string $fileName): void
    {
        Database::get()->prepare('INSERT INTO photos (item_id, file_path, uploaded_at) VALUES (?, ?, ?)')
            ->execute([$itemId, $fileName, date('Y-m-d H:i:s')]);
    }

    /**
     * Validate and save uploaded photos ($_FILES['photos']).
     * Returns error messages; files that pass are stored in /uploads with a random name.
     */
    public static function savePhotos(int $itemId, array $files): array
    {
        $errors = [];
        if (empty($files['name']) || !is_array($files['name'])) {
            return $errors;
        }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $already = count(self::photos($itemId));
        $saved   = 0;

        foreach ($files['name'] as $i => $original) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($already + $saved >= MAX_PHOTOS) {
                $errors[] = 'Only ' . MAX_PHOTOS . ' photos are allowed per item.';
                break;
            }
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "\"$original\" could not be uploaded.";
                continue;
            }
            if ($files['size'][$i] > MAX_PHOTO_SIZE) {
                $errors[] = "\"$original\" is larger than 5 MB.";
                continue;
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($files['tmp_name'][$i]);
            if (!isset($allowed[$mime])) {
                $errors[] = "\"$original\" is not a JPG or PNG image.";
                continue;
            }
            $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
            if (move_uploaded_file($files['tmp_name'][$i], UPLOAD_DIR . $name)) {
                self::addPhoto($itemId, $name);
                $saved++;
            } else {
                $errors[] = "\"$original\" could not be saved.";
            }
        }
        return $errors;
    }
}
