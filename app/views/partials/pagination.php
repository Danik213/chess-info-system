<?php
/** @var int $page */
/** @var int $pages */
if ($pages <= 1) {
    return;
}

$query = $_GET;
unset($query['page']);

$link = fn(int $p): string => '?' . http_build_query($query + ['page' => $p]);

$from = max(1, $page - 2);
$to = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="Сторінки">
    <?php if ($page > 1): ?>
        <a href="<?= e($link($page - 1)) ?>">← Назад</a>
    <?php endif; ?>

    <?php if ($from > 1): ?>
        <a href="<?= e($link(1)) ?>">1</a>
        <?php if ($from > 2): ?><span class="muted">…</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($p = $from; $p <= $to; $p++): ?>
        <?php if ($p === $page): ?>
            <span class="current"><?= $p ?></span>
        <?php else: ?>
            <a href="<?= e($link($p)) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($to < $pages): ?>
        <?php if ($to < $pages - 1): ?><span class="muted">…</span><?php endif; ?>
        <a href="<?= e($link($pages)) ?>"><?= $pages ?></a>
    <?php endif; ?>

    <?php if ($page < $pages): ?>
        <a href="<?= e($link($page + 1)) ?>">Далі →</a>
    <?php endif; ?>
</nav>