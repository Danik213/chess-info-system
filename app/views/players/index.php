<?php
/** @var array $players */
/** @var int $total */
/** @var string $speed */
/** @var int $offset */
/** @var string $search */
/** @var string $platform */
/** @var int $page */
/** @var int $pages */
?>
<h1>Рейтинг гравців</h1>

<div class="toolbar">
    <div class="tabs">
        <?php foreach (Player::SPEEDS as $s): ?>
            <a href="<?= e('?' . http_build_query(['speed' => $s, 'q' => $search, 'platform' => $platform])) ?>"
               class="<?= $s === $speed ? 'active' : '' ?>"><?= e(speed_label($s)) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="tabs">
        <a href="<?= e('?' . http_build_query(['speed' => $speed, 'q' => $search])) ?>"
           class="<?= $platform === '' ? 'active' : '' ?>">Усі</a>
        <?php foreach (Player::PLATFORMS as $key => $name): ?>
            <a href="<?= e('?' . http_build_query(['speed' => $speed, 'q' => $search, 'platform' => $key])) ?>"
               class="<?= $platform === $key ? 'active' : '' ?>"><?= e($name) ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="inline-form">
        <input type="hidden" name="speed" value="<?= e($speed) ?>">
        <input type="hidden" name="platform" value="<?= e($platform) ?>">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Пошук за нікнеймом" maxlength="40">
        <button type="submit" class="btn btn-outline btn-sm">Знайти</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Гравець</th>
                    <th>Платформа</th>
                    <th>Країна</th>
                    <th class="num">Рейтинг</th>
                    <th class="num">Партій</th>
                    <th class="num">% перемог</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($players as $i => $p): ?>
                <tr>
                    <td class="muted"><?= $offset + $i + 1 ?></td>
                    <td>
                        <a href="<?= e(url('/players/' . $p['id'])) ?>"><?= e($p['username']) ?></a>
                        <?php if ($p['title']): ?><span class="badge badge-gold"><?= e($p['title']) ?></span><?php endif; ?>
                    </td>
                    <td><span class="badge"><?= e(Player::PLATFORMS[$p['platform']] ?? $p['platform']) ?></span></td>
                    <td><?= e($p['country'] ?? '—') ?></td>
                    <td class="num"><strong><?= (int) $p['rating'] ?></strong></td>
                    <td class="num"><?= (int) $p['games_total'] ?></td>
                    <td class="num"><?= e(percent((int) $p['wins'], (int) $p['games_total'])) ?>%</td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$players): ?>
                <tr><td colspan="7" class="muted">Гравців з рейтингом у форматі «<?= e(speed_label($speed)) ?>» не знайдено.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="muted" style="margin:14px 0 0">Усього: <?= (int) $total ?></p>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>

<section class="card section">
    <h2>Додати гравця</h2>

    <?php if (Auth::check()): ?>
        <p class="muted">Оберіть платформу й введіть нікнейм: система завантажить профіль і рейтинги у вашу базу.</p>
        <form action="<?= e(url('/players/lookup')) ?>" method="post" class="inline-form">
            <?= Csrf::field() ?>
            <select name="platform" style="width:auto">
                <?php foreach (Player::PLATFORMS as $key => $name): ?>
                    <option value="<?= e($key) ?>"><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="username" placeholder="Наприклад, DrNykterstein" maxlength="30" required>
            <button type="submit" class="btn btn-primary">Додати</button>
        </form>
    <?php else: ?>
        <p class="muted">
            <a href="<?= e(url('/login')) ?>">Увійдіть</a> або
            <a href="<?= e(url('/register')) ?>">зареєструйтесь</a>, щоб додавати гравців з Lichess і Chess.com.
        </p>
    <?php endif; ?>
</section>