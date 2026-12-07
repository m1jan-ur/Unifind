<?php
/**
 * Notification - messages shown on a user's dashboard (FR-10).
 * UML: class Notification. Claim and Item call it when something changes (Observer idea).
 */
class Notification
{
    public static function send(int $userId, string $message, ?string $link = null): void
    {
        Database::get()->prepare('INSERT INTO notifications (user_id, message, link, is_read, created_at) VALUES (?, ?, ?, 0, ?)')
            ->execute([$userId, mb_substr($message, 0, 255), $link, date('Y-m-d H:i:s')]);
    }

    public static function notifyAdmins(string $message, ?string $link = null): void
    {
        foreach (User::adminIds() as $adminId) {
            self::send((int) $adminId, $message, $link);
        }
    }

    public static function forUser(int $userId, int $limit = 20): array
    {
        $stmt = Database::get()->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY notification_id DESC LIMIT $limit");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = Database::get()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function markAllRead(int $userId): void
    {
        Database::get()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
    }

    /** FR-06 + FR-10: tell the owners of matching items that something may be theirs. */
    public static function notifyMatches(array $newItem): int
    {
        $count = 0;
        foreach (Item::findMatches($newItem) as $match) {
            $text = $newItem['type'] === 'found'
                ? 'A found item may match your lost report "' . $match['title'] . '": ' . $newItem['title']
                : 'Someone lost an item that may match the item you found: ' . $newItem['title'];
            self::send((int) $match['reported_by'], $text, 'item.php?id=' . $newItem['item_id']);
            $count++;
        }
        return $count;
    }
}
