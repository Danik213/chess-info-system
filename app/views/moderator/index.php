<?php
/** @var array $comments */
/** @var int $total */
/** @var string $status */
/** @var int $page */
/** @var int $pages */
$tabs = ['visible' => 'Видимі', 'hidden' => 'Приховані', 'all' => 'Усі'];
?>
<h1>Модерація коментарів</h1>

<div class="tabs" style="margin-bottom:20px">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= e(url('/moderator?status=' . $key)) ?>" class="<?= $status === $key ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="stack">
    <?php foreach ($comments as $c): ?>
        <div class="card">
            <div class="section-head">
                <div>
                    <strong><?= e($c['username']) ?></strong>
                    <span class="muted"><?= e(format_date($c['created_at'])) ?></span>
                    <?php if ($c['status'] === 'hidden'): ?><span class="badge badge-loss">прихований</span><?php endif; ?>
                </div>
                <a href="<?= e(url('/games/' . $c['game_id'] . '#comments')) ?>">
                    <?= e($c['white_name']) ?> — <?= e($c['black_name']) ?> →
                </a>
            </div>

            <p><?= nl2br(e($c['body'])) ?></p>

            <?php $action = $c['status'] === 'hidden' ? 'show' : 'hide'; ?>
            <form action="<?= e(url('/moderator/comments/' . $c['id'] . '/' . $action)) ?>" method="post">
                <?= Csrf::field() ?>
                <button type="submit" class="btn <?= $action === 'hide' ? 'btn-danger' : 'btn-outline' ?> btn-sm">
                    <?= $action === 'hide' ? 'Приховати' : 'Показати знову' ?>
                </button>
            </form>
        </div>
    <?php endforeach; ?>

    <?php if (!$comments): ?>
        <div class="card"><p class="muted" style="margin:0">Коментарів не знайдено.</p></div>
    <?php endif; ?>
</div>

<p class="muted">Усього: <?= (int) $total ?></p>
<?php require __DIR__ . '/../partials/pagination.php'; ?>