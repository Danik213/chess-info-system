<?php
/** @var string $pageTitle */
$pageTitle = $pageTitle ?? Env::get('APP_NAME', 'Chess Info System');
$authUser = Auth::user(); // окрема назва, щоб не перезаписувати змінні сторінки
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('/')) ?>" class="logo">
            <span class="logo-icon">♞</span>
            <span class="logo-text">ChessPassport</span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Меню" aria-expanded="false">☰</button>

        <nav class="nav" id="mainNav">
            <a href="<?= e(url('/players')) ?>" class="<?= nav_active('/players') ?>">Гравці</a>
            <a href="<?= e(url('/games')) ?>" class="<?= nav_active('/games') ?>">Партії</a>
            <a href="<?= e(url('/openings')) ?>" class="<?= nav_active('/openings') ?>">Дебюти</a>
            <a href="<?= e(url('/clubs')) ?>" class="<?= nav_active('/clubs') ?>">Клуби</a>
            <a href="<?= e(url('/compare')) ?>" class="<?= nav_active('/compare') ?>">Порівняння</a>

            <?php if ($authUser): ?>
                <a href="<?= e(url('/passport')) ?>" class="nav-accent <?= nav_active('/passport') ?>">★ Паспорт</a>
                <?php if (Auth::isModerator()): ?>
                    <a href="<?= e(url('/moderator')) ?>" class="<?= nav_active('/moderator') ?>">Модерація</a>
                <?php endif; ?>
                <?php if (Auth::isAdmin()): ?>
                    <a href="<?= e(url('/admin/users')) ?>" class="<?= nav_active('/admin') ?>">Адмін</a>
                <?php endif; ?>
                <a href="<?= e(url('/account')) ?>" class="<?= nav_active('/account') ?>"><?= e($authUser['username']) ?></a>
                <form action="<?= e(url('/logout')) ?>" method="post" class="nav-form">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Вийти</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('/login')) ?>" class="<?= nav_active('/login') ?>">Вхід</a>
                <a href="<?= e(url('/register')) ?>" class="btn btn-primary btn-sm">Реєстрація</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main">
    <?php foreach (flash_all() as $type => $message): ?>
        <div class="alert alert-<?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach; ?>