<?php /** @var array $report */ ?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <?php foreach ($report['columns'] as $i => $col): ?>
                    <?php $first = $report['rows'][0][$i] ?? null; ?>
                    <th class="<?= is_int($first) || is_float($first) ? 'num' : '' ?>"><?= e($col) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($report['rows'] as $row): ?>
            <tr>
                <?php foreach ($row as $cell): ?>
                    <td class="<?= is_int($cell) || is_float($cell) ? 'num' : '' ?>"><?= $cell === '' ? '—' : e($cell) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$report['rows']): ?>
            <tr><td colspan="<?= count($report['columns']) ?>" class="muted">Даних немає.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>