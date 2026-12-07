<?php
/** US-04 / FR-05: search and filter lost and found items. */
require __DIR__ . '/includes/bootstrap.php';

$criteria = [
    'q'           => trim($_GET['q'] ?? ''),
    'type'        => in_array($_GET['type'] ?? '', Item::TYPES, true) ? $_GET['type'] : '',
    'category_id' => (int) ($_GET['category_id'] ?? 0) ?: '',
    'location_id' => (int) ($_GET['location_id'] ?? 0) ?: '',
    'date_from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from'] ?? '') ? $_GET['date_from'] : '',
    'date_to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to'] ?? '') ? $_GET['date_to'] : '',
];

$total = Item::countSearch($criteria);
$pages = max(1, (int) ceil($total / ITEMS_PER_PAGE));
$page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$items = Item::search($criteria, ITEMS_PER_PAGE, ($page - 1) * ITEMS_PER_PAGE);

$categories = Lookup::categories();
$locations  = Lookup::locations();

/** Link to another page of the same search. */
function page_link(array $criteria, int $page): string
{
    return url('search.php?' . http_build_query(array_filter($criteria) + ['page' => $page]));
}

$pageTitle = 'Search';
require __DIR__ . '/includes/header.php';
?>
<h1>Search lost and found items</h1>

<form method="get" class="card filters">
    <label class="grow">Keyword
        <input type="text" name="q" value="<?= e($criteria['q']) ?>" placeholder="phone, wallet, umbrella…">
    </label>
    <label>Type
        <select name="type">
            <option value="">Lost and found</option>
            <option value="found" <?= $criteria['type'] === 'found' ? 'selected' : '' ?>>Found items</option>
            <option value="lost" <?= $criteria['type'] === 'lost' ? 'selected' : '' ?>>Lost reports</option>
        </select>
    </label>
    <label>Category
        <select name="category_id">
            <option value="">All</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (string) $criteria['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Location
        <select name="location_id">
            <option value="">All</option>
            <?php foreach ($locations as $l): ?>
                <option value="<?= $l['id'] ?>" <?= (string) $criteria['location_id'] === (string) $l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>From <input type="date" name="date_from" value="<?= e($criteria['date_from']) ?>"></label>
    <label>To <input type="date" name="date_to" value="<?= e($criteria['date_to']) ?>"></label>
    <div class="filter-buttons">
        <button class="btn" type="submit">Search</button>
        <a class="btn btn-outline" href="<?= e(url('search.php')) ?>">Clear</a>
    </div>
</form>

<p class="muted"><?= $total ?> item<?= $total === 1 ? '' : 's' ?> found</p>

<?php if ($items): ?>
    <div class="grid"><?php foreach ($items as $item) echo item_card($item); ?></div>
    <?php if ($pages > 1): ?>
        <nav class="pagination">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="<?= e(page_link($criteria, $p)) ?>" class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php else: ?>
    <div class="card empty">
        <p>No items match your search.</p>
        <p><a class="btn" href="<?= e(url('report.php?type=lost')) ?>">Report your lost item</a> and we will tell you when a match is found.</p>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
