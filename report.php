<?php
/** US-02 / US-03, FR-03 / FR-04: report a lost item or register a found item (with photos). */
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$type = ($_GET['type'] ?? $_POST['type'] ?? 'lost') === 'found' ? 'found' : 'lost';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $errors = Item::validate($_POST, $type);
    if (!$errors) {
        $itemId = Item::create($_POST, $type, (int) $user['user_id']);

        $photoErrors = $type === 'found' ? Item::savePhotos($itemId, $_FILES['photos'] ?? []) : [];
        foreach ($photoErrors as $pe) {
            flash('error', $pe);
        }

        $item    = Item::find($itemId);
        $matches = Notification::notifyMatches($item);   // FR-06 / FR-10

        flash('success', $type === 'lost'
            ? 'Your lost-item report was saved.' . ($matches ? " We found $matches possible match(es) — see below." : ' We will notify you if a matching item is found.')
            : 'Thank you! The found item was registered.' . ($matches ? " $matches owner(s) with a matching lost report were notified." : ''));
        redirect('item.php?id=' . $itemId);
    }
}

$categories = Lookup::categories();
$locations  = Lookup::locations();
$pageTitle  = $type === 'lost' ? 'Report a lost item' : 'Register a found item';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow wide">
    <div class="tabs">
        <a href="<?= e(url('report.php?type=lost')) ?>" class="<?= $type === 'lost' ? 'active' : '' ?>">I lost something</a>
        <a href="<?= e(url('report.php?type=found')) ?>" class="<?= $type === 'found' ? 'active' : '' ?>">I found something</a>
    </div>
    <h1><?= e($pageTitle) ?></h1>
    <p class="muted">
        <?= $type === 'lost'
            ? 'Describe your item so finders can recognise it. We will show you matching found items right away.'
            : 'Thank you for helping! Please hand the item to the International Exchange Office or say where it is kept.' ?>
    </p>

    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <label>Title
            <input type="text" name="title" value="<?= old($_POST, 'title') ?>" required maxlength="120"
                   placeholder="<?= $type === 'lost' ? 'e.g. Blue backpack' : 'e.g. Black Samsung phone' ?>">
        </label>
        <label>Description
            <textarea name="description" rows="4" required minlength="10"
                      placeholder="Colour, brand, size, stickers, what was inside…"><?= old($_POST, 'description') ?></textarea>
        </label>
        <div class="row">
            <label>Category
                <select name="category_id" required>
                    <option value="">Choose…</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string) ($_POST['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Location on campus
                <select name="location_id" required>
                    <option value="">Choose…</option>
                    <?php foreach ($locations as $l): ?>
                        <option value="<?= $l['id'] ?>" <?= (string) ($_POST['location_id'] ?? '') === (string) $l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><?= $type === 'lost' ? 'Date lost' : 'Date found' ?>
                <input type="date" name="event_date" value="<?= old($_POST, 'event_date', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" required>
            </label>
        </div>
        <?php if ($type === 'found'): ?>
            <label>Where is the item now?
                <input type="text" name="storage_place" value="<?= old($_POST, 'storage_place', 'International Exchange Office') ?>" maxlength="150">
            </label>
            <label>Photos <span class="muted">(up to <?= MAX_PHOTOS ?>, JPG or PNG, max 5 MB each)</span>
                <input type="file" name="photos[]" accept="image/jpeg,image/png" multiple>
            </label>
        <?php endif; ?>
        <button class="btn" type="submit"><?= $type === 'lost' ? 'Submit lost report' : 'Register found item' ?></button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
