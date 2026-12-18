<section class="card form">
    <h1>Реєстрація</h1>

    <form action="<?= e(url('/register')) ?>" method="post" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="username">Нікнейм</label>
            <input type="text" id="username" name="username" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
            <?php if ($err = field_error('username')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            <div class="form-hint">3-30 символів: латиниця, цифри, «_» і «-».</div>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required>
            <?php if ($err = field_error('email')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required>
            <?php if ($err = field_error('password')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            <div class="form-hint">Щонайменше 8 символів, з літерою та цифрою.</div>
        </div>

        <div class="form-group">
            <label for="password_confirm">Повторіть пароль</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
            <?php if ($err = field_error('password_confirm')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Створити акаунт</button>
    </form>

    <p class="muted" style="margin-top:18px">
        Уже є акаунт? <a href="<?= e(url('/login')) ?>">Увійти</a>
    </p>
</section>