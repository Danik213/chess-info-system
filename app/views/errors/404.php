<?php
$pageTitle = 'Сторінку не знайдено';
require __DIR__ . '/../layouts/header.php';
?>

<section class="error-page">
    <div class="error-code"><?= (int) ($errorCode ?? 404) ?></div>
    <h1>Сторінку не знайдено</h1>
    <p class="muted">Можливо, адресу введено з помилкою або сторінку ще не створено.</p>
    <a href="<?= e(url('/')) ?>" class="btn btn-primary">На головну</a>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>