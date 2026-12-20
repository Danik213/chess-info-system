<?php
/** @var array $users */
/** @var int $total */
/** @var string $search */
/** @var string $role */
/** @var int $page */
/** @var int $pages */
$active = 'users';
?>
<h1>Адміністрування</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<form method="get" class="filters card">
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Нікнейм або email" maxlength="40">
    <select name="role">
        <option value="">Усі ролі</option>
        <?php foreach (User::ROLES as $r): ?>
            <option value="<?= e($r) ?>" <?= $role === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Знайти</button>
    <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline btn-sm">Скинути</a>
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Користувач</th><th>Email</th><th>Роль</th><th>Нікнейми</th><th>Реєстрація</th><th>Статус</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $isSelf = (int) $u['id'] === (int) Auth::id(); ?>
                <tr>
                    <td><?= e($u['username']) ?><?= $isSelf ? ' <span class="badge badge-gold">це ви</span>' : '' ?></td>
                    <td class="muted"><?= e($u['email']) ?></td>
                    <td>
                        <?php if ($isSelf): ?>
                            <?= e(role_label($u['role'])) ?>
                        <?php else: ?>
                            <form action="<?= e(url('/admin/users/' . $u['id'] . '/role')) ?>" method="post" class="inline-form">
                                <?= Csrf::field() ?>
                                <select name="role" style="width:auto">
                                    <?php foreach (User::ROLES as $r): ?>
                                        <option value="<?= e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">Змінити</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td class="muted">
                        <?= e(implode(' · ', array_filter([
                            $u['lichess_username'] ? 'Lichess: ' . $u['lichess_username'] : null,
                            $u['chesscom_username'] ? 'Chess.com: ' . $u['chesscom_username'] : null,
                        ])) ?: '—') ?>
                    </td>
                    <td class="muted"><?= e(format_date($u['created_at'], false)) ?></td>
                    <td>
                        <?php if ($isSelf): ?>
                            <span class="badge badge-win">активний</span>
                        <?php else: ?>
                            <form action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>" method="post"
                                  onsubmit="return confirm('Змінити статус користувача?');">
                                <?= Csrf::field() ?>
                                <?php if ((int) $u['is_active'] === 1): ?>
                                    <button type="submit" class="btn btn-outline btn-sm">Заблокувати</button>
                                <?php else: ?>
                                    <span class="badge badge-loss">заблокований</span>
                                    <button type="submit" class="btn btn-outline btn-sm">Розблокувати</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td colspan="6" class="muted">Користувачів не знайдено.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="muted" style="margin:14px 0 0">Усього: <?= (int) $total ?></p>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>