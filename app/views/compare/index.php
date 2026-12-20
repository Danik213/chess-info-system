<?php
/** @var array $options */
/** @var int $aId */
/** @var int $bId */
/** @var string|null $error */
/** @var array|null $cmp */

$fmt = fn($v): string => $v === null ? '—' : (is_float($v) ? number_format($v, 1, '.', '') : (string) $v);

// рядки таблиці: назва, функція значення, суфікс, true = більше краще, false = менше краще, null = без підсвічування
$rows = [
    ['Куля',                 fn($m) => $m['ratings']['bullet'],    '',  true],
    ['Бліц',                 fn($m) => $m['ratings']['blitz'],     '',  true],
    ['Рапід',                fn($m) => $m['ratings']['rapid'],     '',  true],
    ['Класика',              fn($m) => $m['ratings']['classical'], '',  true],
    ['Усього партій',        fn($m) => $m['games_total'],          '',  null],
    ['Перемог',              fn($m) => $m['win'],                  '%', true],
    ['Нічиїх',               fn($m) => $m['draw'],                 '%', null],
    ['Поразок',              fn($m) => $m['loss'],                 '%', false],
    ['Очок білими (у базі)', fn($m) => $m['white'],                '%', true],
    ['Очок чорними (у базі)', fn($m) => $m['black'],               '%', true],
    ['Партій у нашій базі',  fn($m) => $m['local_games'],          '',  null],
];
?>
<h1>Порівняння гравців</h1>

<form method="get" class="filters card">
    <select name="a" required style="min-width:220px">
        <option value="">Гравець 1…</option>
        <?php foreach ($options as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= $aId === (int) $o['id'] ? 'selected' : '' ?>>
                <?= e($o['username']) ?> (<?= e(Player::PLATFORMS[$o['platform']] ?? $o['platform']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <span class="muted">проти</span>

    <select name="b" required style="min-width:220px">
        <option value="">Гравець 2…</option>
        <?php foreach ($options as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= $bId === (int) $o['id'] ? 'selected' : '' ?>>
                <?= e($o['username']) ?> (<?= e(Player::PLATFORMS[$o['platform']] ?? $o['platform']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-primary btn-sm">Порівняти</button>
</form>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($cmp === null && !$error): ?>
    <div class="card">
        <p class="muted" style="margin:0">
            Оберіть двох гравців зі списку. Додати нових можна на сторінці
            <a href="<?= e(url('/players')) ?>">«Гравці»</a>.
        </p>
    </div>
<?php endif; ?>

<?php if ($cmp !== null): ?>
    <?php
    $a = $cmp['a'];
    $b = $cmp['b'];
    $h = $cmp['h2h'];
    ?>

    <section class="grid grid-2">
        <?php foreach ([$a, $b] as $m): ?>
            <div class="card stat">
                <h2 style="margin-bottom:6px">
                    <a href="<?= e(url('/players/' . $m['player']['id'])) ?>"><?= e($m['player']['username']) ?></a>
                    <?php if ($m['player']['title']): ?><span class="badge badge-gold"><?= e($m['player']['title']) ?></span><?php endif; ?>
                </h2>
                <div class="stat-label"><?= e(Player::PLATFORMS[$m['player']['platform']] ?? '') ?></div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="card section">
        <h2>Радар навичок</h2>
        <div class="chart-box" style="height:400px">
            <canvas id="compareChart" data-chart="<?= e(json_encode($cmp['chart'], JSON_UNESCAPED_UNICODE)) ?>"></canvas>
        </div>
        <p class="muted" style="margin:12px 0 0">
            Рейтинги наведено до шкали 0-100 (800 → 0, 3500 → 100). «Білими» та «Чорними» — відсоток очок у партіях із нашої бази
            (потрібно щонайменше 3 партії). Підказка при наведенні показує справжні значення.
        </p>
    </section>

    <section class="card section">
        <h2>Порівняння в цифрах</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Показник</th>
                        <th class="num"><?= e($a['player']['username']) ?></th>
                        <th class="num"><?= e($b['player']['username']) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as [$label, $value, $suffix, $higherBetter]): ?>
                    <?php
                    $va = $value($a);
                    $vb = $value($b);
                    $aBetter = $bBetter = false;

                    if ($higherBetter !== null && $va !== null && $vb !== null && $va != $vb) {
                        $aWins = $higherBetter ? $va > $vb : $va < $vb;
                        $aBetter = $aWins;
                        $bBetter = !$aWins;
                    }
                    ?>
                    <tr>
                        <td><?= e($label) ?></td>
                        <td class="num <?= $aBetter ? 'better' : '' ?>"><?= e($fmt($va)) ?><?= $va !== null ? e($suffix) : '' ?></td>
                        <td class="num <?= $bBetter ? 'better' : '' ?>"><?= e($fmt($vb)) ?><?= $vb !== null ? e($suffix) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card section">
        <h2>Особисті зустрічі</h2>

        <?php if ($h['games'] > 0): ?>
            <p>
                У нашій базі <strong><?= (int) $h['games'] ?></strong> парт.:
                <?= e($a['player']['username']) ?> виграв <strong><?= (int) $h['a_wins'] ?></strong>,
                нічиїх <strong><?= (int) $h['draws'] ?></strong>,
                <?= e($b['player']['username']) ?> виграв <strong><?= (int) $h['b_wins'] ?></strong>.
            </p>
            <?php $games = $cmp['h2hGames']; require __DIR__ . '/../partials/games_table.php'; ?>
        <?php else: ?>
            <p class="muted" style="margin:0">У нашій базі немає партій між цими гравцями.</p>
        <?php endif; ?>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="<?= e(asset('js/compare.js')) ?>"></script>
<?php endif; ?>