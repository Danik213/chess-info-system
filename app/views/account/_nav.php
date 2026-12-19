<?php /** @var string $active */ ?>
<div class="tabs" style="margin-bottom:22px">
    <a href="<?= e(url('/account')) ?>" class="<?= $active === 'profile' ? 'active' : '' ?>">Профіль</a>
    <a href="<?= e(url('/account/import')) ?>" class="<?= $active === 'import' ? 'active' : '' ?>">Імпорт партій</a>
    <a href="<?= e(url('/account/games')) ?>" class="<?= $active === 'games' ? 'active' : '' ?>">Мої партії</a>
    <a href="<?= e(url('/account/clubs')) ?>" class="<?= $active === 'clubs' ? 'active' : '' ?>">Мої клуби</a>
    <a href="<?= e(url('/passport')) ?>">★ Паспорт</a>
</div>