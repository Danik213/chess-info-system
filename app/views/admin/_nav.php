<?php /** @var string $active */ ?>
<div class="tabs no-print" style="margin-bottom:22px">
    <a href="<?= e(url('/admin/users')) ?>" class="<?= $active === 'users' ? 'active' : '' ?>">Користувачі</a>
    <a href="<?= e(url('/admin/openings')) ?>" class="<?= $active === 'openings' ? 'active' : '' ?>">Довідник дебютів</a>
    <a href="<?= e(url('/admin/sync')) ?>" class="<?= $active === 'sync' ? 'active' : '' ?>">Оновлення даних</a>
    <a href="<?= e(url('/admin/reports')) ?>" class="<?= $active === 'reports' ? 'active' : '' ?>">Звіти</a>
</div>