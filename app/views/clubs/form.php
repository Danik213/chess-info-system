<?php
/** @var array|null $club */
$isEdit = $club !== null;
$action = $isEdit ? '/clubs/' . $club['id'] . '/update' : '/clubs';
?>
<section class="card form">
    <h1><?= $isEdit ? 'Редагування клубу' : 'Новий клуб' ?></h1>

    <form action="<?= e(url($action)) ?>" method="post" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="name">Назва</label>
            <input type="text" id="name" name="name" maxlength="80" required autofocus
                   value="<?= e(old('name', $club['name'] ?? '')) ?>">
            <?php if ($err = field_error('name')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Опис</label>
            <textarea id="description" name="description" maxlength="2000"><?= e(old('description', $club['description'] ?? '')) ?></textarea>
            <?php if ($err = field_error('description')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Зберегти' : 'Створити клуб' ?></button>
        <a href="<?= e(url($isEdit ? '/clubs/' . $club['id'] : '/clubs')) ?>" class="btn btn-outline">Скасувати</a>
    </form>
</section>