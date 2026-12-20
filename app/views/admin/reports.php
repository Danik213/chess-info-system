<?php
/** @var string $view */
/** @var array $reports */
$active = 'reports';
?>
<h1 class="no-print">Адміністрування</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<?php if ($view !== ''): ?>
    <?php $report = $reports[$view]; ?>
    <div class="section-head">
        <h2><?= e($report['title']) ?></h2>
        <div class="inline-form no-print">
            <a href="<?= e(url('/admin/reports')) ?>" class="btn btn-outline btn-sm">← Усі звіти</a>
            <a href="<?= e(url('/admin/reports/' . $view . '/csv')) ?>" class="btn btn-outline btn-sm">Завантажити CSV</a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Друкувати</button>
        </div>
    </div>
    <p class="muted">Сформовано <?= e(date('d.m.Y H:i')) ?> · рядків: <?= count($report['rows']) ?><?= count($report['rows']) >= 1000 ? ' (показано перші 1000, повний набір у CSV)' : '' ?></p>
    <div class="card"><?php require __DIR__ . '/../partials/report_table.php'; ?></div>

<?php else: ?>
    <div class="stack">
        <?php foreach ($reports as $type => $report): ?>
            <section class="card">
                <div class="section-head">
                    <h2><?= e($report['title']) ?></h2>
                    <div class="inline-form">
                        <a href="<?= e(url('/admin/reports?view=' . $type)) ?>" class="btn btn-outline btn-sm">Повний звіт / друк</a>
                        <a href="<?= e(url('/admin/reports/' . $type . '/csv')) ?>" class="btn btn-outline btn-sm">CSV</a>
                    </div>
                </div>
                <p class="muted">Перші 10 рядків.</p>
                <?php require __DIR__ . '/../partials/report_table.php'; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>