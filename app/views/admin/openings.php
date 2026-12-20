<?php
/** @var array $openings */
/** @var int $total */
/** @var string $group */
/** @var string $search */
/** @var int $page */
/** @var int $pages */
$active = 'openings';
?>
<h1>Адміністрування</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<section class="card">
    <h2>Додати дебют</h2>
    <form action="<?= e(url('/admin/openings')) ?>" method="post" novalidate>
        <?= Csrf::field() ?>
        <div class="grid grid-3">
            <div class="form-group">
                <label for="eco">Код ECO</label>
                <input type="text" id="eco" name="eco" maxlength="3" placeholder="B90" value="<?= e(old('eco')) ?>" required>
                <?php if ($err = field_error('eco')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>
            <div class="form-group" style="grid-column: span 2">
                <label for="name">Назва</label>
                <input type="text" id="name" name="name" maxlength="150" value="<?= e(old('name')) ?>" required>
                <?php if ($err = field_error('name')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="moves">Ходи (необов'язково)</label>
            <input type="text" id="moves" name="moves" maxlength="255" placeholder="1. e4 c5" value="<?= e(old('moves')) ?>">
            <?php if ($err = field_error('moves')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Опис (необов'язково)</label>
            <textarea id="description" name="description" maxlength="2000"><?= e(old('description')) ?></textarea>
            <?php if ($err = field_error('description')): ?><div class="field-error"><?= e($err) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-sm">Додати</button>
    </form>
</section>

<div class="toolbar section">
    <div class="tabs">
        <a href="<?= e(url('/admin/openings')) ?>" class="<?= $group === '' ? 'active' : '' ?>">Усі</a>
        <?php foreach (Opening::GROUPS as $letter => $title): ?>
            <a href="<?= e(url('/admin/openings?group=' . $letter)) ?>" title="<?= e($title) ?>"
               class="<?= $group === $letter ? 'active' : '' ?>"><?= e($letter) ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="inline-form">
        <input type="hidden" name="group" value="<?= e($group) ?>">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Назва або код ECO" maxlength="40">
        <button type="submit" class="btn btn-outline btn-sm">Знайти</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ECO</th><th>Дебют</th><th class="num">Партій</th><th>Дії</th></tr>
            </thead>
            <tbody>
            <?php foreach ($openings as $o): ?>
                <tr>
                    <td><span class="badge"><?= e($o['eco']) ?></span></td>
                    <td><a href="<?= e(url('/openings/' . $o['id'])) ?>"><?= e($o['name']) ?></a></td>
                    <td class="num"><?= (int) $o['games'] ?></td>
                    <td>
                        <details class="inline-edit">
                            <summary>Редагувати</summary>
                            <form action="<?= e(url('/admin/openings/' . $o['id'] . '/update')) ?>" method="post">
                                <?= Csrf::field() ?>
                                <input type="text" name="eco" maxlength="3" value="<?= e($o['eco']) ?>" required>
                                <input type="text" name="name" maxlength="150" value="<?= e($o['name']) ?>" required>
                                <input type="text" name="moves" maxlength="255" placeholder="Ходи" value="">
                                <textarea name="description" maxlength="2000" placeholder="Опис"></textarea>
                                <button type="submit" class="btn btn-primary btn-sm">Зберегти</button>
                            </form>
                            <form action="<?= e(url('/admin/openings/' . $o['id'] . '/delete')) ?>" method="post"
                                  onsubmit="return confirm('Видалити дебют з довідника? Партії залишаться без прив\'язки до нього.');">
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$openings): ?>
                <tr><td colspan="4" class="muted">Дебютів не знайдено.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="muted" style="margin:14px 0 0">Усього: <?= (int) $total ?>. Поля «Ходи» й «Опис» у формі редагування перезаписуються тим, що ви введете, тож заповніть їх повністю.</p>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>