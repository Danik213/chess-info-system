<?php /** @var string $token */ ?>
<section class="card form">
    <h1>Новий пароль</h1>

    <form action="<?= e(url('/reset-password/' . $token)) ?>" method="post" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="password">Новий пароль</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required autofocus>
            <?php if ($err = field_error('password')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            <div class="form-hint">Щонайменше 8 символів, з літерою та цифрою.</div>
        </div>

        <div class="form-group">
            <label for="password_confirm">Повторіть пароль</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
            <?php if ($err = field_error('password_confirm')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Зберегти пароль</button>
    </form>
</section>