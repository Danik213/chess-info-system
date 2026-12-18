<?php
/** @var array $stats */
/** @var array $topPlayers */
/** @var array $latestGames */
?>

<section class="hero">
    <h1>Дізнайся, чому ти програєш, і стань сильнішим</h1>
    <p>
        «Шаховий паспорт» аналізує твої партії з Lichess: показує слабкі дебюти,
        проблеми з часом на годиннику та підказує, що варто вивчити далі.
    </p>
    <div class="hero-actions">
        <?php if (Auth::check()): ?>
            <a href="<?= e(url('/passport')) ?>" class="btn btn-primary">Відкрити мій паспорт</a>
        <?php else: ?>
            <a href="<?= e(url('/register')) ?>" class="btn btn-primary">Створити паспорт</a>
            <a href="<?= e(url('/login')) ?>" class="btn btn-outline">Увійти</a>
        <?php endif; ?>
        <a href="<?= e(url('/players')) ?>" class="btn btn-outline">Рейтинг гравців</a>
    </div>
</section>

<section class="section grid grid-4">
    <div class="card stat">
        <div class="stat-value"><?= (int) $stats['players'] ?></div>
        <div class="stat-label">гравців</div>
    </div>
    <div class="card stat">
        <div class="stat-value"><?= (int) $stats['games'] ?></div>
        <div class="stat-label">партій</div>
    </div>
    <div class="card stat">
        <div class="stat-value"><?= (int) $stats['openings'] ?></div>
        <div class="stat-label">дебютів у довіднику</div>
    </div>
    <div class="card stat">
        <div class="stat-value"><?= (int) $stats['clubs'] ?></div>
        <div class="stat-label">клубів</div>
    </div>
</section>

<section class="section grid grid-2">
    <div class="card">
        <div class="section-head">
            <h2>Топ гравців</h2>
            <a href="<?= e(url('/players')) ?>">Усі гравці →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Гравець</th><th class="num">Рапід</th><th class="num">Бліц</th></tr>
                </thead>
                <tbody>
                <?php foreach ($topPlayers as $p): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/players/' . $p['id'])) ?>"><?= e($p['username']) ?></a>
                            <?php if ($p['title']): ?><span class="badge badge-gold"><?= e($p['title']) ?></span><?php endif; ?>
                        </td>
                        <td class="num"><?= $p['rating_rapid'] !== null ? (int) $p['rating_rapid'] : '—' ?></td>
                        <td class="num"><?= $p['rating_blitz'] !== null ? (int) $p['rating_blitz'] : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$topPlayers): ?>
                    <tr><td colspan="3" class="muted">Гравців поки немає.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="section-head">
            <h2>Останні партії</h2>
            <a href="<?= e(url('/games')) ?>">Усі партії →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Партія</th><th>Результат</th></tr>
                </thead>
                <tbody>
                <?php foreach ($latestGames as $g): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/games/' . $g['id'])) ?>">
                                <?= e($g['white_name']) ?> — <?= e($g['black_name']) ?>
                            </a>
                            <div class="muted"><?= e($g['opening_name'] ?? 'Дебют не визначено') ?> · <?= e(speed_label($g['speed'])) ?></div>
                        </td>
                        <td><?= e($g['result']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$latestGames): ?>
                    <tr><td colspan="2" class="muted">Партій поки немає.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>