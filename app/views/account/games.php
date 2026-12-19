<?php
/** @var array $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
$active = 'games';
?>
<h1>Мої партії</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<?php if (!$rows): ?>
    <div class="card">
        <p class="muted" style="margin:0">
            Збережених партій поки немає. Відкрийте будь-яку <a href="<?= e(url('/games')) ?>">партію</a> і натисніть «Зберегти партію».
        </p>
    </div>
<?php endif; ?>

<div class="stack">
    <?php foreach ($rows as $r): ?>
        <div class="card">
            <div class="section-head">
                <h3 style="margin:0">
                    <a href="<?= e(url('/games/' . $r['game_id'])) ?>"><?= e($r['white_name']) ?> — <?= e($r['black_name']) ?></a>
                    <span class="muted"><?= e($r['result']) ?></span>
                </h3>
                <span class="muted">
                    <?= e(speed_label($r['speed'])) ?> · <?= e(format_date($r['played_at'], false)) ?>
                    <?= $r['opening_name'] ? ' · ' . e($r['opening_name']) : '' ?>
                </span>
            </div>

            <form action="<?= e(url('/account/games/' . $r['game_id'] . '/note')) ?>" method="post">
                <?= Csrf::field() ?>
                <div class="form-group">
                    <textarea name="note" maxlength="2000" placeholder="Ваша нотатка до партії"><?= e($r['note'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Зберегти нотатку</button>
            </form>

            <form action="<?= e(url('/account/games/' . $r['game_id'] . '/remove')) ?>" method="post" style="margin-top:8px"
                  onsubmit="return confirm('Прибрати партію зі збережених разом з нотаткою?');">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-outline btn-sm">Прибрати зі збережених</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<p class="muted">Усього: <?= (int) $total ?></p>
<?php require __DIR__ . '/../partials/pagination.php'; ?>