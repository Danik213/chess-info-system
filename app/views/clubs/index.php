<?php
/** @var array $clubs */
/** @var int $total */
/** @var string $search */
/** @var int $page */
/** @var int $pages */
?>
<div class="section-head">
    <h1>Клуби</h1>
    <?php if (Auth::check()): ?>
        <a href="<?= e(url('/clubs/create')) ?>" class="btn btn-primary btn-sm">+ Створити клуб</a>
    <?php endif; ?>
</div>

<form method="get" class="filters card">
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Пошук за назвою" maxlength="40">
    <button type="submit" class="btn btn-primary btn-sm">Знайти</button>
    <a href="<?= e(url('/clubs')) ?>" class="btn btn-outline btn-sm">Скинути</a>
</form>

<div class="grid grid-3">
    <?php foreach ($clubs as $c): ?>
        <div class="card">
            <h3><a href="<?= e(url('/clubs/' . $c['id'])) ?>"><?= e($c['name']) ?></a></h3>
            <p class="muted" style="min-height:3em">
                <?= e(mb_strimwidth((string) ($c['description'] ?? 'Опису поки немає.'), 0, 110, '…', 'UTF-8')) ?>
            </p>
            <p class="muted" style="margin:0">
                Учасників: <strong><?= (int) $c['members'] ?></strong> ·
                турнірів: <strong><?= (int) $c['tournaments'] ?></strong><br>
                Власник: <?= e($c['owner_name']) ?>
            </p>
        </div>
    <?php endforeach; ?>
</div>

<?php if (!$clubs): ?>
    <div class="card"><p class="muted" style="margin:0">Клубів не знайдено.</p></div>
<?php endif; ?>

<p class="muted">Усього: <?= (int) $total ?></p>
<?php require __DIR__ . '/../partials/pagination.php'; ?>