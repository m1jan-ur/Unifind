<?php
/** FR-03: the person who reported an item (or an admin) can edit it. */
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$item = Item::find((int) ($_GET['id'] ?? 0));
if (!$item) {
    http_response_code(404);
    exit('Item not found.');
}
$isOwner = (int) $item['reported_by'] === (int) $user['user_id'];
if (!$isOwner && !is_admin()) {
    http_response_code(403);
    exit('You can only edit your own reports.');
}

$errors = [];
$data   = $item;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data   = array_merge($item, $_POST);
    $errors = Item::validate($_POST, $item['type']);
    if (!$errors) {
        Item::update((int) $item['item_id'], $_POST);
        foreach (Item::savePhotos((int) $item['item_id'], $_FILES['photos'] ?? []) as $pe) {
            flash('error', $pe);
        }
        flash('success', 'Changes saved.');
        redirect('item.php?id=' . $item['item_id']);
    }
}

$categories = Lookup::categories();
$locations  = Lookup::locations();
$photos     = Item::photos((int) $item['item_id']);
$pageTitle  = 'Edit item';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow wide">
    <p><a href="<?= e(url('item.php?id=' . $item['item_id'])) ?>">← Back to item</a></p>
    <h1>Edit “<?= e($item['title']) ?>”</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <label>Title <input type="text" name="title" value="<?= old($data, 'title') ?>" required maxlength="120"></label>
        <label>Description <textarea name="description" rows="4" required><?= old($data, 'description') ?></textarea></label>
        <div class="row">
            <label>Category
                <select name="category_id" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string) $data['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Location
                <select name="location_id" required>
                    <?php foreach ($locations as $l): ?>
                        <option value="<?= $l['id'] ?>" <?= (string) $data['location_id'] === (string) $l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date <input type="date" name="event_date" value="<?= old($data, 'event_date') ?>" max="<?= date('Y-m-d') ?>" required></label>
        </div>
        <?php if ($item['type'] === 'found'): ?>
            <label>Where is the item now? <input type="text" name="storage_place" value="<?= old($data, 'storage_place') ?>" maxlength="150"></label>
            <?php if (count($photos) < MAX_PHOTOS): ?>
                <label>Add photos <span class="muted">(<?= count($photos) ?> of <?= MAX_PHOTOS ?> used)</span>
                    <input type="file" name="photos[]" accept="image/jpeg,image/png" multiple>
                </label>
            <?php endif; ?>
        <?php endif; ?>
        <button class="btn" type="submit">Save changes</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
