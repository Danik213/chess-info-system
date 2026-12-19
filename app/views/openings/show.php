<?php
/** @var array $opening */
/** @var array $stats */
/** @var array $topPlayers */
/** @var array $games */

$total = $stats['games'];
$w = percent($stats['white_wins'], $total, 1);
$d = percent($stats['draws'], $total, 1);
$b = percent($stats['black_wins'], $total, 1);
?>
<h1>
    <?= e($opening['name']) ?>
    <span class="badge badge-gold"><?= e($opening['eco']) ?></span>
</h1>

<p class="muted">
    Група <?= e(substr($opening['eco'], 0, 1)) ?>:
    <?= e(Opening::GROUPS[substr($opening['eco'], 0, 1)] ?? '') ?>
    <?php if ($opening['moves']): ?> · ходи: <strong><?= e($opening['moves']) ?></strong><?php endif; ?>
</p>

<?php if ($opening['description']): ?>
    <p><?= e($opening['description']) ?></p>
<?php endif; ?>

<section class="card section">
    <h2>Статистика за партіями в базі</h2>
    <?php if ($total > 0): ?>
        <div class="wdl-bar">
            <span class="bar-white" style="width: <?= e($w) ?>%"></span>
            <span class="bar-draw" style="width: <?= e($d) ?>%"></span>
            <span class="bar-black" style="width: <?= e($b) ?>%"></span>
        </div>
        <p class="muted">
            Партій: <?= $total ?> ·
            перемоги білих <?= $stats['white_wins'] ?> (<?= e($w) ?>%) ·
            нічиї <?= $stats['draws'] ?> (<?= e($d) ?>%) ·
            перемоги чорних <?= $stats['black_wins'] ?> (<?= e($b) ?>%)
        </p>
    <?php else: ?>
        <p class="muted">У базі ще немає партій із цим дебютом. Вони з'являються після імпорту партій гравців.</p>
    <?php endif; ?>
</section>

<section class="grid grid-2 section">
    <div class="card">
        <h2>Хто частіше грає</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Гравець</th><th class="num">Партій</th><th class="num">% перемог</th></tr>
                </thead>
                <tbody>
                <?php foreach ($topPlayers as $p): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/players/' . $p['id'])) ?>"><?= e($p['username']) ?></a>
                            <span class="muted"><?= e(Player::PLATFORMS[$p['platform']] ?? '') ?></span>
                        </td>
                        <td class="num"><?= (int) $p['games'] ?></td>
                        <td class="num"><?= e(percent((int) $p['wins'], (int) $p['games'], 0)) ?>%</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$topPlayers): ?>
                    <tr><td colspan="3" class="muted">Даних немає.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="section-head">
            <h2>Останні партії</h2>
            <a href="<?= e(url('/games?opening=' . $opening['id'])) ?>">Усі →</a>
        </div>
        <?php require __DIR__ . '/../partials/games_table.php'; ?>
    </div>
</section>