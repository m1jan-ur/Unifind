<?php
/** Home page: quick search + the newest found and lost items. */
require __DIR__ . '/includes/bootstrap.php';

$pageTitle  = 'Home';
$found      = Item::recent('found', 6);
$lost       = Item::recent('lost', 6);
$categories = Lookup::categories();
$locations  = Lookup::locations();
$stats      = Item::stats();

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div>
        <p class="eyebrow">University Lost &amp; Found</p>
        <h1>Lost something on campus?<br>Let’s get it back to you.</h1>
        <p class="lead">Search everything handed in, report what you lost, or register an item you found.
            The International Exchange Office checks every claim before an item is returned.</p>
        <div class="hero-actions">
            <a class="btn" href="<?= e(url('report.php?type=lost')) ?>">I lost something</a>
            <a class="btn btn-outline" href="<?= e(url('report.php?type=found')) ?>">I found something</a>
        </div>
    </div>
    <div class="hero-stats">
        <div><strong><?= $stats['found'] ?></strong><span>found items waiting</span></div>
        <div><strong><?= $stats['lost'] ?></strong><span>open lost reports</span></div>
        <div><strong><?= $stats['returned'] ?></strong><span>items returned</span></div>
    </div>
</section>

<form class="search-bar card" method="get" action="<?= e(url('search.php')) ?>">
    <input type="text" name="q" placeholder="What are you looking for? e.g. phone, ID card, umbrella">
    <select name="category_id">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="location_id">
        <option value="">All locations</option>
        <?php foreach ($locations as $l): ?>
            <option value="<?= $l['id'] ?>"><?= e($l['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Search</button>
</form>

<section>
    <div class="section-head">
        <h2>Recently found</h2>
        <a href="<?= e(url('search.php?type=found')) ?>">See all found items →</a>
    </div>
    <?php if ($found): ?>
        <div class="grid"><?php foreach ($found as $item) echo item_card($item); ?></div>
    <?php else: ?>
        <p class="empty">No found items yet.</p>
    <?php endif; ?>
</section>

<section>
    <div class="section-head">
        <h2>Recently lost</h2>
        <a href="<?= e(url('search.php?type=lost')) ?>">See all lost reports →</a>
    </div>
    <?php if ($lost): ?>
        <div class="grid"><?php foreach ($lost as $item) echo item_card($item); ?></div>
    <?php else: ?>
        <p class="empty">No lost reports yet.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
