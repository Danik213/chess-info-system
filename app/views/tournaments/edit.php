<?php
/** @var array $tournament */
/** @var array $members */
/** @var array $byUser */
/** @var array $oldResults */
?>
<h1>Редагування турніру</h1>
<p class="muted">Клуб: <a href="<?= e(url('/clubs/' . $tournament['club_id'])) ?>"><?= e($tournament['club_name']) ?></a></p>

<?php if ($err = field_error('results')): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endif; ?>

<form action="<?= e(url('/tournaments/' . $tournament['id'] . '/update')) ?>" method="post" novalidate>
    <?= Csrf::field() ?>

    <section class="card form" style="max-width:none">
        <div class="grid grid-3">
            <div class="form-group">
                <label for="name">Назва</label>
                <input type="text" id="name" name="name" maxlength="100" required value="<?= e(old('name', $tournament['name'])) ?>">
                <?php if ($err = field_error('name')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="start_date">Дата початку</label>
                <input type="date" id="start_date" name="start_date" required value="<?= e(old('start_date', $tournament['start_date'])) ?>">
                <?php if ($err = field_error('start_date')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="status">Статус</label>
                <select id="status" name="status">
                    <?php $currentStatus = old('status', $tournament['status']); ?>
                    <?php foreach (Tournament::STATUSES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $currentStatus === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($err = field_error('status')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="card section">
        <h2>Результати учасників</h2>
        <p class="muted">Заповніть кількість партій і очки (перемога 1, нічия 0.5). Місця розрахуються автоматично. Порожні рядки пропускаються.</p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Учасник</th><th>Партій</th><th>Очки</th></tr>
                </thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <?php
                    $uid = (int) $m['id'];
                    $g = $oldResults['games'][$uid] ?? ($byUser[$uid]['games_played'] ?? '');
                    $p = $oldResults['points'][$uid] ?? ($byUser[$uid]['points'] ?? '');
                    ?>
                    <tr>
                        <td><?= e($m['username']) ?></td>
                        <td><input type="number" name="games[<?= $uid ?>]" min="0" max="999" step="1" style="width:110px" value="<?= e($g) ?>"></td>
                        <td><input type="number" name="points[<?= $uid ?>]" min="0" max="999" step="0.5" style="width:110px" value="<?= e($p) ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div style="margin-top:18px">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="<?= e(url('/tournaments/' . $tournament['id'])) ?>" class="btn btn-outline">Скасувати</a>
    </div>
</form>

<form action="<?= e(url('/tournaments/' . $tournament['id'] . '/delete')) ?>" method="post"
      onsubmit="return confirm('Видалити турнір разом з результатами?');" style="margin-top:28px">
    <?= Csrf::field() ?>
    <button type="submit" class="btn btn-danger btn-sm">Видалити турнір</button>
</form>