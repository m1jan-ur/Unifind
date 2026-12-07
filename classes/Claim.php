<?php
/**
 * Claim - a request by a user to get a found item back.
 * UML: class Claim with operations submit(), approve(), reject().
 */
class Claim
{
    private const SELECT = "SELECT cl.*, i.title AS item_title, i.type AS item_type, i.status AS item_status,
                u.name AS claimant_name, u.email AS claimant_email, u.phone AS claimant_phone
            FROM claims cl
            JOIN items i ON i.item_id = cl.item_id
            JOIN users u ON u.user_id = cl.user_id";

    /** Returns why this user cannot claim this item, or null if they can. */
    public static function cannotClaimReason(array $item, int $userId): ?string
    {
        if ($item['type'] !== 'found') {
            return 'Only found items can be claimed.';
        }
        if ((int) $item['reported_by'] === $userId) {
            return 'You registered this item yourself.';
        }
        if (!in_array($item['status'], ['open', 'claimed'], true)) {
            return 'This item is no longer available.';
        }
        if (self::hasApprovedClaim((int) $item['item_id'])) {
            return 'This item has already been given to its owner.';
        }
        if (self::hasClaim((int) $item['item_id'], $userId)) {
            return 'You already claimed this item.';                         // FR-07
        }
        return null;
    }

    public static function hasClaim(int $itemId, int $userId): bool
    {
        $stmt = Database::get()->prepare('SELECT COUNT(*) FROM claims WHERE item_id = ? AND user_id = ?');
        $stmt->execute([$itemId, $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function hasApprovedClaim(int $itemId): bool
    {
        $stmt = Database::get()->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND status = 'approved'");
        $stmt->execute([$itemId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * FR-07: submit a claim. Returns error messages (empty = saved).
     * Sequence diagram: ClaimController -> Claim::submit -> INSERT claims, UPDATE items, notify admins.
     */
    public static function submit(int $itemId, int $userId, string $proof): array
    {
        $item = Item::find($itemId);
        if (!$item) {
            return ['Item not found.'];
        }
        if ($reason = self::cannotClaimReason($item, $userId)) {
            return [$reason];
        }
        $proof = trim($proof);
        if (mb_strlen($proof) < 20) {
            return ['Describe something only the owner would know (at least 20 characters).'];
        }

        $pdo = Database::get();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO claims (item_id, user_id, proof_description, status, submitted_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$itemId, $userId, $proof, 'pending', date('Y-m-d H:i:s')]);
        Item::setStatus($itemId, 'claimed');
        $pdo->commit();

        Notification::notifyAdmins('New claim to review for "' . $item['title'] . '".', 'admin/claims.php');
        return [];
    }

    public static function find(int $claimId): ?array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE cl.claim_id = ?');
        $stmt->execute([$claimId]);
        return $stmt->fetch() ?: null;
    }

    public static function byUser(int $userId): array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE cl.user_id = ? ORDER BY cl.submitted_at DESC, cl.claim_id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function forItem(int $itemId): array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE cl.item_id = ? ORDER BY cl.claim_id');
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    /** Admin list, optionally only one status. */
    public static function all(?string $status = null): array
    {
        if ($status) {
            $stmt = Database::get()->prepare(self::SELECT . ' WHERE cl.status = ? ORDER BY cl.claim_id DESC');
            $stmt->execute([$status]);
            return $stmt->fetchAll();
        }
        return Database::get()->query(self::SELECT . ' ORDER BY cl.claim_id DESC')->fetchAll();
    }

    /**
     * FR-08: approve a claim. All other pending claims on the same item are rejected,
     * in one transaction so two claims can never both be approved.
     */
    public static function approve(int $claimId, int $adminId, string $note = ''): ?string
    {
        $claim = self::find($claimId);
        if (!$claim || $claim['status'] !== 'pending') {
            return 'Only pending claims can be approved.';
        }
        $now = date('Y-m-d H:i:s');
        $pdo = Database::get();
        $pdo->beginTransaction();

        $others = $pdo->prepare("SELECT user_id FROM claims WHERE item_id = ? AND claim_id <> ? AND status = 'pending'");
        $others->execute([$claim['item_id'], $claimId]);
        $rejectedUsers = $others->fetchAll(PDO::FETCH_COLUMN);

        $pdo->prepare("UPDATE claims SET status = 'approved', admin_note = ?, reviewed_by = ?, reviewed_at = ? WHERE claim_id = ?")
            ->execute([trim($note) ?: null, $adminId, $now, $claimId]);
        $pdo->prepare("UPDATE claims SET status = 'rejected', admin_note = ?, reviewed_by = ?, reviewed_at = ?
                       WHERE item_id = ? AND claim_id <> ? AND status = 'pending'")
            ->execute(['Another claim for this item was approved.', $adminId, $now, $claim['item_id'], $claimId]);
        Item::setStatus((int) $claim['item_id'], 'claimed');
        $pdo->commit();

        Notification::send((int) $claim['user_id'],
            'Your claim for "' . $claim['item_title'] . '" was approved. Collect it at the International Exchange Office.',
            'item.php?id=' . $claim['item_id']);
        foreach ($rejectedUsers as $uid) {
            Notification::send((int) $uid, 'Your claim for "' . $claim['item_title'] . '" was not approved.',
                'dashboard.php');
        }
        return null;
    }

    /** Reject a claim. If no pending or approved claim is left, the item becomes open again. */
    public static function reject(int $claimId, int $adminId, string $note = ''): ?string
    {
        $claim = self::find($claimId);
        if (!$claim || $claim['status'] !== 'pending') {
            return 'Only pending claims can be rejected.';
        }
        $pdo = Database::get();
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE claims SET status = 'rejected', admin_note = ?, reviewed_by = ?, reviewed_at = ? WHERE claim_id = ?")
            ->execute([trim($note) ?: null, $adminId, date('Y-m-d H:i:s'), $claimId]);

        $left = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND status IN ('pending','approved')");
        $left->execute([$claim['item_id']]);
        if ((int) $left->fetchColumn() === 0 && $claim['item_status'] === 'claimed') {
            Item::setStatus((int) $claim['item_id'], 'open');
        }
        $pdo->commit();

        $msg = 'Your claim for "' . $claim['item_title'] . '" was not approved.';
        if (trim($note) !== '') {
            $msg .= ' Reason: ' . trim($note);
        }
        Notification::send((int) $claim['user_id'], mb_substr($msg, 0, 255), 'dashboard.php');
        return null;
    }
}
