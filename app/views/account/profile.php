<?php
/** @var array $user */
/** @var array $players */
$active = 'profile';
?>
<h1>Мій кабінет</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<section class="grid grid-2">
    <div class="card">
        <h2>Профіль</h2>
        <p class="muted" style="margin-top:0">
            <?= e($user['username']) ?> · <?= e(role_label($user['role'])) ?> ·
            з нами з <?= e(format_date($user['created_at'], false)) ?>
        </p>

        <form action="<?= e(url('/account/update')) ?>" method="post" novalidate>
            <?= Csrf::field() ?>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e(old('email', $user['email'])) ?>">
                <?php if ($err = field_error('email')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="lichess_username">Нікнейм на Lichess</label>
                <input type="text" id="lichess_username" name="lichess_username" maxlength="30"
                       value="<?= e(old('lichess_username', (string) $user['lichess_username'])) ?>">
                <?php if ($err = field_error('lichess_username')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="chesscom_username">Нікнейм на Chess.com</label>
                <input type="text" id="chesscom_username" name="chesscom_username" maxlength="30"
                       value="<?= e(old('chesscom_username', (string) $user['chesscom_username'])) ?>">
                <?php if ($err = field_error('chesscom_username')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
                <div class="form-hint">Нікнейми потрібні для імпорту ваших партій і «Шахового паспорта». Систему не підтверджує, що акаунт ваш.</div>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">Зберегти</button>
        </form>
    </div>

    <div class="card" id="password">
        <h2>Зміна пароля</h2>

        <form action="<?= e(url('/account/password')) ?>" method="post" novalidate>
            <?= Csrf::field() ?>

            <div class="form-group">
                <label for="current_password">Поточний пароль</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                <?php if ($err = field_error('current_password')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="new_password">Новий пароль</label>
                <input type="password" id="new_password" name="password" autocomplete="new-password" required>
                <?php if ($err = field_error('password')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
                <div class="form-hint">Щонайменше 8 символів, з літерою та цифрою.</div>
            </div>

            <div class="form-group">
                <label for="new_password_confirm">Повторіть новий пароль</label>
                <input type="password" id="new_password_confirm" name="password_confirm" autocomplete="new-password" required>
                <?php if ($err = field_error('password_confirm')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">Змінити пароль</button>
        </form>
    </div>
</section>

<section class="card section">
    <h2>Мої шахові профілі</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Гравець</th><th>Платформа</th><th class="num">Куля</th><th class="num">Бліц</th><th class="num">Рапід</th><th class="num">Партій</th></tr>
            </thead>
            <tbody>
            <?php foreach ($players as $p): ?>
                <tr>
                    <td>
                        <a href="<?= e(url('/players/' . $p['id'])) ?>"><?= e($p['username']) ?></a>
                        <?php if ($p['title']): ?><span class="badge badge-gold"><?= e($p['title']) ?></span><?php endif; ?>
                    </td>
                    <td><span class="badge"><?= e(Player::PLATFORMS[$p['platform']] ?? $p['platform']) ?></span></td>
                    <td class="num"><?= $p['rating_bullet'] !== null ? (int) $p['rating_bullet'] : '—' ?></td>
                    <td class="num"><?= $p['rating_blitz'] !== null ? (int) $p['rating_blitz'] : '—' ?></td>
                    <td class="num"><?= $p['rating_rapid'] !== null ? (int) $p['rating_rapid'] : '—' ?></td>
                    <td class="num"><?= (int) $p['games_total'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$players): ?>
                <tr><td colspan="6" class="muted">
                    Профілів поки немає. Вкажіть нікнейм вище й виконайте <a href="<?= e(url('/account/import')) ?>">імпорт партій</a>.
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>