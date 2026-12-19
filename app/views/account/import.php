<?php
/** @var array $user */
/** @var int $limit */
$active = 'import';
?>
<h1>Імпорт партій</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<section class="grid grid-2">
    <?php foreach (Player::PLATFORMS as $key => $name): ?>
        <?php $nick = (string) ($key === 'chesscom' ? $user['chesscom_username'] : $user['lichess_username']); ?>
        <div class="card">
            <h2><?= e($name) ?></h2>

            <?php if ($nick !== ''): ?>
                <p>Нікнейм: <strong><?= e($nick) ?></strong></p>
                <p class="muted">Завантажимо до <?= (int) $limit ?> останніх партій (куля, бліц, рапід, класика). Раніше імпортовані партії не дублюються.</p>
                <form action="<?= e(url('/account/import')) ?>" method="post">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="platform" value="<?= e($key) ?>">
                    <button type="submit" class="btn btn-primary">Імпортувати мої партії</button>
                </form>
            <?php else: ?>
                <p class="muted">
                    Нікнейм не вказано. <a href="<?= e(url('/account')) ?>">Додайте його в профілі</a>.
                </p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>

<section class="card section">
    <h2>Одна партія Lichess за посиланням</h2>
    <p class="muted">Вставте посилання на будь-яку партію з Lichess: вона з'явиться у базі й одразу відкриється.</p>

    <form action="<?= e(url('/account/import/game')) ?>" method="post" class="inline-form">
        <?= Csrf::field() ?>
        <input type="text" name="url" placeholder="https://lichess.org/abcd1234" maxlength="120" style="width:360px" required>
        <button type="submit" class="btn btn-primary">Додати партію</button>
    </form>
    <p class="form-hint">Для Chess.com окремі партії за посиланням не підтримуються: імпортуйте партії гравця повністю.</p>
</section>