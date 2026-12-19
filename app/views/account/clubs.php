<?php
/** @var array $clubs */
/** @var int $userId */
$active = 'clubs';
?>
<div class="section-head">
    <h1>Мої клуби</h1>
    <a href="<?= e(url('/clubs/create')) ?>" class="btn btn-primary btn-sm">+ Створити клуб</a>
</div>
<?php require __DIR__ . '/_nav.php'; ?>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Клуб</th><th>Роль</th><th class="num">Учасників</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($clubs as $c): ?>
                <?php $isOwner = (int) $c['owner_id'] === $userId; ?>
                <tr>
                    <td><a href="<?= e(url('/clubs/' . $c['id'])) ?>"><?= e($c['name']) ?></a></td>
                    <td><span class="badge <?= $isOwner ? 'badge-gold' : '' ?>"><?= $isOwner ? 'власник' : 'учасник' ?></span></td>
                    <td class="num"><?= (int) $c['members'] ?></td>
                    <td class="num">
                        <?php if (!$isOwner): ?>
                            <form action="<?= e(url('/clubs/' . $c['id'] . '/leave')) ?>" method="post" style="display:inline">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-outline btn-sm">Вийти</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$clubs): ?>
                <tr><td colspan="4" class="muted">Ви ще не в жодному клубі. <a href="<?= e(url('/clubs')) ?>">Знайти клуб</a>.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>