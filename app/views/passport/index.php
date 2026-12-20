<?php
/** @var array $players */
/** @var array|null $selected */
/** @var array|null $report */
?>
<div class="profile-head">
    <div>
        <h1>★ Шаховий паспорт</h1>
        <p class="muted">Персональний аналіз ваших партій: слабкі місця, часовий тиск, прогалини в репертуарі.</p>
    </div>

    <?php if ($report && $report['total'] > 0): ?>
        <a href="<?= e(url('/passport/print?player=' . $selected['id'])) ?>" target="_blank" class="btn btn-primary btn-sm">Версія для друку / PDF</a>
    <?php endif; ?>
</div>

<?php if (!$players): ?>
    <div class="card">
        <h2>Паспорт ще не створено</h2>
        <p class="muted">Щоб побудувати паспорт, вкажіть свій нікнейм у <a href="<?= e(url('/account')) ?>">профілі</a> та виконайте <a href="<?= e(url('/account/import')) ?>">імпорт партій</a>.</p>
    </div>
<?php else: ?>
    <?php if (count($players) > 1): ?>
        <div class="tabs" style="margin-bottom:20px">
            <?php foreach ($players as $p): ?>
                <a href="<?= e(url('/passport?player=' . $p['id'])) ?>"
                   class="<?= (int) $p['id'] === (int) $selected['id'] ? 'active' : '' ?>">
                    <?= e($p['username']) ?> · <?= e(Player::PLATFORMS[$p['platform']] ?? $p['platform']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted">Гравець: <strong><?= e($selected['username']) ?></strong> · <?= e(Player::PLATFORMS[$selected['platform']] ?? '') ?></p>
    <?php endif; ?>

    <?php if ($report['total'] === 0): ?>
        <div class="card">
            <p class="muted" style="margin:0">
                У базі ще немає партій цього гравця. Виконайте <a href="<?= e(url('/account/import')) ?>">імпорт партій</a>.
            </p>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/_report.php'; ?>
    <?php endif; ?>
<?php endif; ?>