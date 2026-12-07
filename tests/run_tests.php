<?php
/**
 * UniFind automated tests (no extra install needed).
 * Run from the project folder:   php tests/run_tests.php
 *   (on Windows with XAMPP:      C:\xampp\php\php.exe tests\run_tests.php)
 *
 * Each test builds a fresh in-memory SQLite database with the same tables and the
 * sample data from database/unifind.sql, so the real MySQL database is never touched.
 * Test IDs match the test cases in the project report (Section 7).
 */
putenv('UNIFIND_DSN=sqlite::memory:');
require __DIR__ . '/../includes/bootstrap.php';

$passed = 0;
$failed = 0;

function fresh_database(): void
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents(__DIR__ . '/schema_sqlite.sql'));
    // Re-use the INSERT statements of the real MySQL file as sample data.
    $sql = file_get_contents(__DIR__ . '/../database/unifind.sql');
    preg_match_all('/^INSERT INTO.*?;\s*$/ms', $sql, $inserts);
    foreach ($inserts[0] as $insert) {
        $pdo->exec($insert);
    }
    Database::setConnection($pdo);
}

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    fresh_database();
    try {
        $fn();
        $passed++;
        echo "  PASS  $name\n";
    } catch (Throwable $t) {
        $failed++;
        echo "  FAIL  $name\n        " . $t->getMessage() . "\n";
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new Exception($message);
    }
}

function validItem(array $override = []): array
{
    return array_merge([
        'title' => 'Red wallet', 'description' => 'Red leather wallet with a bus card inside',
        'category_id' => 2, 'location_id' => 5, 'event_date' => date('Y-m-d'),
    ], $override);
}

echo "\nUniFind automated tests\n=======================\n";

// ---------------- Users ----------------
test('TC-01 registration rejects a non-university e-mail (FR-01)', function () {
    $errors = User::validateRegistration(['name' => 'Kim', 'email' => 'kim@gmail.com', 'password' => 'Secret123', 'password_confirm' => 'Secret123']);
    check(count($errors) === 1 && str_contains($errors[0], 'university'), 'expected the university e-mail error');
});

test('Registration accepts a valid university account and hashes the password', function () {
    $data = ['name' => 'Kim', 'email' => 'kim@' . ALLOWED_EMAIL_DOMAIN, 'password' => 'Secret123', 'password_confirm' => 'Secret123'];
    check(User::validateRegistration($data) === [], 'valid data should have no errors');
    $id   = User::register($data);
    $user = User::findById($id);
    check($user['password_hash'] !== 'Secret123' && password_verify('Secret123', $user['password_hash']), 'password must be stored as a hash');
});

test('Registration rejects a weak password and a duplicate e-mail', function () {
    $errors = User::validateRegistration(['name' => 'X', 'email' => 'student@deu.ac.kr', 'password' => 'short', 'password_confirm' => 'short']);
    check(count($errors) === 2, 'expected duplicate e-mail + weak password errors, got ' . count($errors));
});

test('Login works with the right password and fails with a wrong one', function () {
    check(is_array(User::attemptLogin('student@deu.ac.kr', 'Student@123')), 'correct password should log in');
    check(is_string(User::attemptLogin('student@deu.ac.kr', 'wrong')), 'wrong password must fail');
});

test("TC-08 SQL injection in the login form does not log in (NFR-01)", function () {
    check(is_string(User::attemptLogin("' OR '1'='1", "' OR '1'='1")), 'injection must not log in');
    check(count(User::all()) === 3, 'users table must be unchanged');
});

test('A blocked user cannot log in (FR-11)', function () {
    User::setBlocked(2, true);
    $r = User::attemptLogin('student@deu.ac.kr', 'Student@123');
    check(is_string($r) && str_contains($r, 'blocked'), 'blocked user must be refused');
});

// ---------------- Items ----------------
test('Item validation rejects missing fields and a future date', function () {
    check(count(Item::validate([], 'lost')) >= 4, 'empty form should give several errors');
    $future = Item::validate(validItem(['event_date' => date('Y-m-d', strtotime('+3 days'))]), 'lost');
    check($future === ['The date cannot be in the future.'], 'future date must be rejected');
    check(Item::validate(validItem(), 'lost') === [], 'valid item should pass');
});

test('A user can report a lost item and edit it (FR-03)', function () {
    $id = Item::create(validItem(), 'lost', 2);
    Item::update($id, validItem(['title' => 'Dark red wallet']));
    $item = Item::find($id);
    check($item['title'] === 'Dark red wallet' && $item['status'] === 'open' && $item['type'] === 'lost', 'item not saved correctly');
});

test('TC-04 search filters by category, location and date (FR-05)', function () {
    $r = Item::search(['category_id' => 1, 'location_id' => 1, 'date_from' => '2026-11-20']);
    check(count($r) === 2, 'expected the found phone and the lost phone, got ' . count($r));
    check(count(Item::search(['q' => 'umbrella'])) === 1, 'keyword search should find the umbrella');
    check(count(Item::search(['type' => 'found'])) === 3, 'expected 3 found items');
});

test('TC-05 empty search returns all open items, and archived items are hidden', function () {
    check(Item::countSearch([]) === 5, 'expected 5 items');
    Item::setStatus(3, 'archived');
    check(Item::countSearch([]) === 4, 'archived item must be hidden');
});

test('FR-06 matching: the lost phone matches the found phone', function () {
    $lostPhone = Item::find(5);
    $matches   = Item::findMatches($lostPhone);
    check(count($matches) === 1 && (int) $matches[0]['item_id'] === 1, 'expected found item #1 as the match');
});

test('FR-06 + FR-10: registering a matching found item notifies the owner', function () {
    $id = Item::create(validItem(['category_id' => 3, 'location_id' => 2, 'event_date' => '2026-11-28', 'title' => 'Navy backpack']), 'found', 3);
    $sent = Notification::notifyMatches(Item::find($id));
    check($sent === 1 && Notification::unreadCount(2) === 1, 'Mina should get one notification');
});

test('FR-09 archive job archives only open items older than 90 days', function () {
    $old   = Item::create(validItem(['event_date' => date('Y-m-d', strtotime('-120 days'))]), 'lost', 2);
    $fresh = Item::create(validItem(['event_date' => date('Y-m-d', strtotime('-5 days'))]), 'lost', 2);
    check(Item::archiveOld() >= 1 && Item::find($old)['status'] === 'archived', 'old item should be archived');
    check(Item::find($fresh)['status'] === 'open', 'recent item must stay open');
});

// ---------------- Claims ----------------
test('US-05 a user can claim a found item; the item becomes "claimed" and admins are notified', function () {
    $errors = Claim::submit(1, 2, 'Black Samsung, clear case, lock screen shows my cat.');
    check($errors === [], 'claim should be accepted: ' . implode(', ', $errors));
    check(Item::find(1)['status'] === 'claimed', 'item status should be claimed');
    check(Notification::unreadCount(1) === 1, 'admin should be notified');
});

test('TC-06 the same user cannot claim the same item twice (FR-07)', function () {
    Claim::submit(1, 2, 'Black Samsung, clear case, lock screen shows my cat.');
    $errors = Claim::submit(1, 2, 'Trying a second time with another long text.');
    check($errors === ['You already claimed this item.'], 'second claim must be refused');
});

test('A finder cannot claim their own item, and lost reports cannot be claimed', function () {
    check(Claim::submit(1, 3, 'I am the finder trying to claim this item.') === ['You registered this item yourself.'], 'own item');
    check(Claim::submit(4, 3, 'Trying to claim a lost report, not allowed.') === ['Only found items can be claimed.'], 'lost report');
});

test('A claim needs a real proof of ownership (at least 20 characters)', function () {
    check(count(Claim::submit(1, 2, 'mine')) === 1, 'short proof must be refused');
});

test('TC-07 approving claim A rejects pending claim B (FR-08)', function () {
    $c = User::register(['name' => 'Other', 'email' => 'other@deu.ac.kr', 'password' => 'Secret123']);
    Claim::submit(1, 2, 'Black Samsung, clear case, lock screen shows my cat.');
    Claim::submit(1, $c, 'It is a black phone, I lost it in the library.');
    $claims = Claim::forItem(1);
    check(Claim::approve((int) $claims[0]['claim_id'], 1, 'Proof matches') === null, 'approve should succeed');
    $after = Claim::forItem(1);
    check($after[0]['status'] === 'approved' && $after[1]['status'] === 'rejected', 'A approved, B rejected');
    check(Claim::cannotClaimReason(Item::find(1), 99) !== null, 'nobody else may claim it now');
    check(Notification::unreadCount(2) === 1 && Notification::unreadCount($c) === 1, 'both claimants notified');
});

test('Rejecting the only claim makes the item open again', function () {
    Claim::submit(1, 2, 'Black Samsung, clear case, lock screen shows my cat.');
    $claim = Claim::byUser(2)[0];
    check(Claim::reject((int) $claim['claim_id'], 1, 'Wrong colour') === null, 'reject should succeed');
    check(Item::find(1)['status'] === 'open', 'item should be open again');
    check(Claim::approve((int) $claim['claim_id'], 1) !== null, 'a rejected claim cannot be approved later');
});

// ---------------- Lists ----------------
test('FR-11 admin can add a category but not delete one that is in use', function () {
    check(Lookup::add('category', 'Sports equipment') === null, 'add should work');
    check(Lookup::add('category', 'Sports equipment') !== null, 'duplicate must be refused');
    check(Lookup::delete('category', 1) !== null, 'Electronics is used by items');
});

test('Output escaping turns HTML into harmless text (XSS)', function () {
    check(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'e() must escape HTML');
});

echo "-----------------------\n$passed passed, $failed failed\n\n";
exit($failed ? 1 : 0);
