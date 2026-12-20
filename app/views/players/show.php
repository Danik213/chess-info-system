<?php
/** @var array $player */
/** @var array $openings */
/** @var array $games */
/** @var array $chart */

$total = (int) $player['games_total'];
$winP  = percent((int) $player['wins'], $total);
$drawP = percent((int) $player['draws'], $total);
$lossP = percent((int) $player['losses'], $total);
?>
<?php
$platformName = Player::PLATFORMS[$player['platform']] ?? $player['platform'];
$profileUrl = $player['platform'] === 'chesscom'
    ? 'https://www.chess.com/member/' . rawurlencode($player['username'])
    : 'https://lichess.org/@/' . rawurlencode($player['external_id']);
?>
<div class="profile-head">
    <div>
        <h1>
            <?= e($player['username']) ?>
            <?php if ($player['title']): ?><span class="badge badge-gold"><?= e($player['title']) ?></span><?php endif; ?>
            <span class="badge"><?= e($platformName) ?></span>
        </h1>
        <p class="muted">
            <?php if ($player['country']): ?>Країна: <?= e($player['country']) ?> · <?php endif; ?>
            Дані оновлено: <?= e(format_date($player['updated_at'])) ?> ·
            <a href="<?= e($profileUrl) ?>" target="_blank" rel="noopener">Профіль на <?= e($platformName) ?> ↗</a>
        </p>
    </div>
        <a href="<?= e(url('/compare?a=' . $player['id'])) ?>" class="btn btn-outline btn-sm">Порівняти з іншим</a>
        <?php if (Auth::check()): ?>
        <div class="inline-form">
            <form action="<?= e(url('/players/' . $player['id'] . '/import')) ?>" method="post">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-primary btn-sm">Імпортувати партії</button>
            </form>
            <form action="<?= e(url('/players/lookup')) ?>" method="post">
                <?= Csrf::field() ?>
                <input type="hidden" name="platform" value="<?= e($player['platform']) ?>">
                <input type="hidden" name="username" value="<?= e($player['username']) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Оновити з <?= e($platformName) ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>

<section class="grid grid-4">
    <?php foreach (Player::SPEEDS as $s): ?>
        <?php $r = $player['rating_' . $s]; ?>
        <div class="card stat">
            <div class="stat-value"><?= $r !== null ? (int) $r : '—' ?></div>
            <div class="stat-label"><?= e(speed_label($s)) ?></div>
        </div>
    <?php endforeach; ?>
</section>

<section class="card section">
    <h2>Статистика партій</h2>
    <?php if ($total > 0): ?>
        <div class="wdl-bar">
            <span class="wdl-win" style="width: <?= e($winP) ?>%"></span>
            <span class="wdl-draw" style="width: <?= e($drawP) ?>%"></span>
            <span class="wdl-loss" style="width: <?= e($lossP) ?>%"></span>
        </div>
        <p class="muted">
            Усього <?= $total ?> ·
            перемог <?= (int) $player['wins'] ?> (<?= e($winP) ?>%) ·
            нічиїх <?= (int) $player['draws'] ?> (<?= e($drawP) ?>%) ·
            поразок <?= (int) $player['losses'] ?> (<?= e($lossP) ?>%)
        </p>
    <?php else: ?>
        <p class="muted">Статистики поки немає.</p>
    <?php endif; ?>
</section>

<section class="card section">
    <h2>Динаміка рейтингу</h2>
    <?php if ($chart['count'] >= 2): ?>
        <div class="tabs" id="chartTabs" style="margin-bottom:14px">
            <?php foreach ($chart['datasets'] as $d): ?>
                <a href="#" data-speed="<?= e($d['speed']) ?>"><?= e($d['label']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="chart-box">
            <canvas id="ratingChart" data-chart="<?= e(json_encode($chart, JSON_UNESCAPED_UNICODE)) ?>"></canvas>
        </div>
    <?php else: ?>
        <p class="muted">Недостатньо даних для графіка. Натисніть «Оновити з Lichess», щоб завантажити історію рейтингу.</p>
    <?php endif; ?>
</section>

<section class="grid grid-2 section">
    <div class="card">
        <h2>Улюблені дебюти</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Дебют</th><th class="num">Партій</th><th class="num">% перемог</th></tr>
                </thead>
                <tbody>
                <?php foreach ($openings as $o): ?>
                    <tr>
                        <td><?= e($o['name']) ?> <span class="muted"><?= e($o['eco'] ?? '') ?></span></td>
                        <td class="num"><?= (int) $o['games'] ?></td>
                        <td class="num"><?= e(percent((int) $o['wins'], (int) $o['games'], 0)) ?>%</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$openings): ?>
                    <tr><td colspan="3" class="muted">Партій гравця в базі ще немає.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

          <div class="section-head">
            <h2>Останні партії</h2>
            <a href="<?= e(url('/games?player=' . $player['id'])) ?>">Усі →</a>
        </div>
            <table>
                <thead>
                    <tr><th>Суперник</th><th>Результат</th><th>Дата</th></tr>
                </thead>
                <tbody>
                <?php foreach ($games as $g): ?>
                    <?php
                    $isWhite = (int) $g['white_player_id'] === (int) $player['id'];
                    $opponent = $isWhite ? $g['black_name'] : $g['white_name'];
                    if ($g['result'] === '1/2-1/2') {
                        $label = 'Нічия'; $class = 'badge';
                    } elseif (($g['result'] === '1-0') === $isWhite) {
                        $label = 'Перемога'; $class = 'badge badge-win';
                    } else {
                        $label = 'Поразка'; $class = 'badge badge-loss';
                    }
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/games/' . $g['id'])) ?>"><?= e($opponent) ?></a>
                            <div class="muted"><?= $isWhite ? 'білими' : 'чорними' ?> · <?= e(speed_label($g['speed'])) ?></div>
                        </td>
                        <td><span class="<?= $class ?>"><?= $label ?></span></td>
                        <td class="muted"><?= e(format_date($g['played_at'], false)) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$games): ?>
                    <tr><td colspan="3" class="muted">Партій гравця в базі ще немає.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php if ($chart['count'] >= 2): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="<?= e(asset('js/charts.js')) ?>"></script>
<?php endif; ?>