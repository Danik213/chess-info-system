<section class="card form">
    <h1>Вхід</h1>

    <form action="<?= e(url('/login')) ?>" method="post" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="login">Нікнейм або email</label>
            <input type="text" id="login" name="login" value="<?= e(old('login')) ?>" autocomplete="username" required autofocus>
        </div>

        <div class="form-group">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-primary">Увійти</button>
    </form>

    <p class="muted" style="margin-top:18px">
        <a href="<?= e(url('/forgot-password')) ?>">Забули пароль?</a><br>
        Немає акаунта? <a href="<?= e(url('/register')) ?>">Зареєструватися</a>
    </p>
</section>