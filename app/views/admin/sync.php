<?php
/** @var array|null $results */
/** @var array $counters */
/** @var int $max */
$active = 'sync';

$statusLabels = ['updated' => 'оновлено', 'not_found' => 'не знайдено на платформі', 'error' => 'помилка'];
$statusClass = ['updated' => 'badge badge-win', 'not_found' => 'badge', 'error' => 'badge badge-loss'];
?>
<h1>Адміністрування</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<section class="grid grid-4">
    <div class="card stat"><div class="stat-value"><?= (int) $counters['profiles'] ?></div><div class="stat-label">гравців із профілем</div></div>
    <div class="card stat"><div class="stat-value"><?= (int) $counters['stubs'] ?></div><div class="stat-label">суперників без профілю</div></div>
    <div class="card stat"><div class="stat-value"><?= (int) $counters['games'] ?></div><div class="stat-label">партій у базі</div></div>
    <div class="card stat"><div class="stat-value"><?= (int) $counters['openings'] ?></div><div class="stat-label">дебютів у довіднику</div></div>
</section>

<section class="card section">
    <h2>Оновити дані з Lichess і Chess.com</h2>
    <p class="muted">
        За один запуск обробляється до <?= (int) $max ?> гравців (щоб не перевантажувати платформи); між гравцями робиться пауза.
        Першими беруться ті, чиї дані найстаріші.
    </p>

    <form action="<?= e(url('/admin/sync')) ?>" method="post" class="filters" style="padding:0">
        <?= Csrf::field() ?>

        <select name="scope">
            <option value="profiles">Оновити профілі гравців</option>
            <option value="stubs">Заповнити профілі суперників</option>
        </select>

        <select name="platform">
            <option value="">Усі платформи</option>
            <?php foreach (Player::PLATFORMS as $key => $name): ?>
                <option value="<?= e($key) ?>"><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="number" name="count" min="1" max="<?= (int) $max ?>" value="3" style="width:90px" title="Скільки гравців">

        <label class="check"><input type="checkbox" name="with_games" value="1"> також підвантажити нові партії</label>

        <button type="submit" class="btn btn-primary btn-sm">Запустити</button>
    </form>
</section>

<?php if ($results !== null): ?>
    <section class="card section">
        <h2>Результат</h2>
        <?php if (!$results): ?>
            <p class="muted" style="margin:0">Немає гравців, яких потрібно оновити за такими умовами.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Гравець</th><th>Платформа</th><th>Результат</th><th class="num">Нових партій</th></tr></thead>
                    <tbody>
                    <?php foreach ($results as $r): ?>
                        <tr>
                            <td><a href="<?= e(url('/players/' . $r['player']['id'])) ?>"><?= e($r['player']['username']) ?></a></td>
                            <td><?= e(Player::PLATFORMS[$r['player']['platform']] ?? '') ?></td>
                            <td>
                                <span class="<?= e($statusClass[$r['status']]) ?>"><?= e($statusLabels[$r['status']]) ?></span>
                                <?php if ($r['message']): ?><span class="muted"> <?= e($r['message']) ?></span><?php endif; ?>
                            </td>
                            <td class="num"><?= $r['added'] !== null ? (int) $r['added'] : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>