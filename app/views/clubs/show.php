<?php
/** @var array $club */
/** @var array $members */
/** @var array $tournaments */
/** @var bool $isMember */
/** @var bool $canManage */
/** @var bool $canDelete */

$isOwner = Auth::check() && Auth::id() === (int) $club['owner_id'];
?>
<div class="profile-head">
    <div>
        <h1><?= e($club['name']) ?></h1>
        <p class="muted">
            Власник: <?= e($club['owner_name']) ?> ·
            створено <?= e(format_date($club['created_at'], false)) ?> ·
            учасників: <?= count($members) ?>
        </p>
    </div>

    <div class="inline-form">
        <?php if (Auth::check() && !$isMember): ?>
            <form action="<?= e(url('/clubs/' . $club['id'] . '/join')) ?>" method="post">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-primary btn-sm">Вступити в клуб</button>
            </form>
        <?php elseif (Auth::check() && $isMember && !$isOwner): ?>
            <form action="<?= e(url('/clubs/' . $club['id'] . '/leave')) ?>" method="post">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-outline btn-sm">Вийти з клубу</button>
            </form>
        <?php elseif (!Auth::check()): ?>
            <a href="<?= e(url('/login')) ?>" class="btn btn-outline btn-sm">Увійдіть, щоб вступити</a>
        <?php endif; ?>

        <?php if ($canManage): ?>
            <a href="<?= e(url('/clubs/' . $club['id'] . '/edit')) ?>" class="btn btn-outline btn-sm">Редагувати</a>
        <?php endif; ?>

        <?php if ($canDelete): ?>
            <form action="<?= e(url('/clubs/' . $club['id'] . '/delete')) ?>" method="post"
                  onsubmit="return confirm('Видалити клуб разом з усіма його турнірами?');">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($club['description']): ?>
    <section class="card"><?= nl2br(e($club['description'])) ?></section>
<?php endif; ?>

<section class="grid grid-2 section">
    <div class="card">
        <div class="section-head">
            <h2>Турніри</h2>
            <?php if ($canManage): ?>
                <a href="<?= e(url('/clubs/' . $club['id'] . '/tournaments/create')) ?>">+ Новий турнір</a>
            <?php endif; ?>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Назва</th><th>Дата</th><th>Статус</th></tr>
                </thead>
                <tbody>
                <?php foreach ($tournaments as $t): ?>
                    <?php
                    $statusClass = match ($t['status']) {
                        'ongoing'  => 'badge badge-gold',
                        'finished' => 'badge badge-win',
                        default    => 'badge',
                    };
                    ?>
                    <tr>
                        <td><a href="<?= e(url('/tournaments/' . $t['id'])) ?>"><?= e($t['name']) ?></a></td>
                        <td class="muted"><?= e(format_date($t['start_date'], false)) ?></td>
                        <td><span class="<?= $statusClass ?>"><?= e(Tournament::STATUSES[$t['status']] ?? $t['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$tournaments): ?>
                    <tr><td colspan="3" class="muted">Турнірів поки немає.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Учасники</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Користувач</th><th>Нік на платформах</th><th>З нами з</th></tr>
                </thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td>
                            <?= e($m['username']) ?>
                            <?php if ((int) $m['id'] === (int) $club['owner_id']): ?><span class="badge badge-gold">власник</span><?php endif; ?>
                        </td>
                        <td class="muted">
                            <?= e(implode(' · ', array_filter([
                                $m['lichess_username'] ? 'Lichess: ' . $m['lichess_username'] : null,
                                $m['chesscom_username'] ? 'Chess.com: ' . $m['chesscom_username'] : null,
                            ])) ?: '—') ?>
                        </td>
                        <td class="muted"><?= e(format_date($m['joined_at'], false)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>