<?php
/** @var array $openings */
/** @var int $total */
/** @var string $group */
/** @var string $search */
/** @var bool $playedOnly */
/** @var int $page */
/** @var int $pages */

$link = fn(array $extra): string => '?' . http_build_query(array_filter(
    $extra + ['group' => $group, 'q' => $search, 'played' => $playedOnly ? '1' : ''],
    fn($v) => $v !== ''
));
?>
<h1>Довідник дебютів</h1>

<div class="toolbar">
    <div class="tabs">
        <a href="<?= e($link(['group' => ''])) ?>" class="<?= $group === '' ? 'active' : '' ?>">Усі</a>
        <?php foreach (Opening::GROUPS as $letter => $title): ?>
            <a href="<?= e($link(['group' => $letter])) ?>" title="<?= e($title) ?>"
               class="<?= $group === $letter ? 'active' : '' ?>"><?= e($letter) ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="inline-form">
        <input type="hidden" name="group" value="<?= e($group) ?>">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Назва або код ECO" maxlength="40">
        <label class="check"><input type="checkbox" name="played" value="1" <?= $playedOnly ? 'checked' : '' ?>> лише з партіями</label>
        <button type="submit" class="btn btn-outline btn-sm">Знайти</button>
    </form>
</div>

<p class="muted">
    A: фланговi та нетипові · B: напіввідкриті · C: відкриті · D: закриті · E: індійські захисти
</p>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ECO</th>
                    <th>Дебют</th>
                    <th class="num">Партій</th>
                    <th>Білі / нічия / чорні</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($openings as $o): ?>
                <?php
                $games = (int) $o['games'];
                $w = percent((int) $o['white_wins'], $games, 0);
                $d = percent((int) $o['draws'], $games, 0);
                $b = percent((int) $o['black_wins'], $games, 0);
                ?>
                <tr>
                    <td><span class="badge"><?= e($o['eco']) ?></span></td>
                    <td><a href="<?= e(url('/openings/' . $o['id'])) ?>"><?= e($o['name']) ?></a></td>
                    <td class="num"><?= $games ?></td>
                    <td style="min-width:200px">
                        <?php if ($games > 0): ?>
                            <div class="wdl-bar slim">
                                <span class="bar-white" style="width: <?= e($w) ?>%"></span>
                                <span class="bar-draw" style="width: <?= e($d) ?>%"></span>
                                <span class="bar-black" style="width: <?= e($b) ?>%"></span>
                            </div>
                            <span class="muted"><?= e($w) ?>% / <?= e($d) ?>% / <?= e($b) ?>%</span>
                        <?php else: ?>
                            <span class="muted">немає партій у базі</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$openings): ?>
                <tr><td colspan="4" class="muted">Дебютів не знайдено.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="muted" style="margin:14px 0 0">Усього: <?= (int) $total ?></p>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>