<?php /** @var array $club */ ?>
<section class="card form">
    <h1>Новий турнір</h1>
    <p class="muted">Клуб: <a href="<?= e(url('/clubs/' . $club['id'])) ?>"><?= e($club['name']) ?></a></p>

    <form action="<?= e(url('/clubs/' . $club['id'] . '/tournaments')) ?>" method="post" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="name">Назва турніру</label>
            <input type="text" id="name" name="name" maxlength="100" required autofocus value="<?= e(old('name')) ?>">
            <?php if ($err = field_error('name')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="start_date">Дата початку</label>
            <input type="date" id="start_date" name="start_date" required value="<?= e(old('start_date', date('Y-m-d'))) ?>">
            <?php if ($err = field_error('start_date')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Створити турнір</button>
        <a href="<?= e(url('/clubs/' . $club['id'])) ?>" class="btn btn-outline">Скасувати</a>
    </form>
</section>