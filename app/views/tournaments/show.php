<?php
/** @var array $tournament */
/** @var array $results */
/** @var bool $canManage */

$statusClass = match ($tournament['status']) {
    'ongoing'  => 'badge badge-gold',
    'finished' => 'badge badge-win',
    default    => 'badge',
};
?>
<div class="profile-head">
    <div>
        <h1><?= e($tournament['name']) ?></h1>
        <p class="muted">
            Клуб: <a href="<?= e(url('/clubs/' . $tournament['club_id'])) ?>"><?= e($tournament['club_name']) ?></a> ·
            початок: <?= e(format_date($tournament['start_date'], false)) ?> ·
            <span class="<?= $statusClass ?>"><?= e(Tournament::STATUSES[$tournament['status']] ?? $tournament['status']) ?></span>
        </p>
    </div>

    <?php if ($canManage): ?>
        <a href="<?= e(url('/tournaments/' . $tournament['id'] . '/edit')) ?>" class="btn btn-outline btn-sm">Редагувати та внести результати</a>
    <?php endif; ?>
</div>

<section class="card">
    <h2>Турнірна таблиця</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Місце</th><th>Учасник</th><th class="num">Партій</th><th class="num">Очки</th></tr>
            </thead>
            <tbody>
            <?php foreach ($results as $r): ?>
                <tr>
                    <td><strong><?= (int) $r['place'] ?></strong></td>
                    <td><?= e($r['username']) ?></td>
                    <td class="num"><?= (int) $r['games_played'] ?></td>
                    <td class="num"><strong><?= e(rtrim(rtrim(number_format((float) $r['points'], 1, '.', ''), '0'), '.')) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$results): ?>
                <tr><td colspan="4" class="muted">Результатів поки немає.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>