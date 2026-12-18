<section class="card form">
    <h1>Відновлення пароля</h1>
    <p class="muted">Введіть email, з яким ви реєструвалися. Ми надішлемо посилання для встановлення нового пароля.</p>

    <form action="<?= e(url('/forgot-password')) ?>" method="post" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus>
            <?php if ($err = field_error('email')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Надіслати посилання</button>
    </form>

    <p class="muted" style="margin-top:18px">
        <a href="<?= e(url('/login')) ?>">← Повернутися до входу</a>
    </p>
</section>