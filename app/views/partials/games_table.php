<?php
/** @var array $games */
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Партія</th>
                <th>Результат</th>
                <th>Дебют</th>
                <th>Формат</th>
                <th>Дата</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($games as $g): ?>
            <tr>
                <td>
                    <a href="<?= e(url('/games/' . $g['id'])) ?>">
                        <?= e($g['white_name']) ?><?= $g['white_rating'] ? ' (' . (int) $g['white_rating'] . ')' : '' ?>
                        — <?= e($g['black_name']) ?><?= $g['black_rating'] ? ' (' . (int) $g['black_rating'] . ')' : '' ?>
                    </a>
                    <div class="muted"><?= e(Player::PLATFORMS[$g['platform']] ?? $g['platform']) ?></div>
                </td>
                <td title="<?= e(result_label($g['result'])) ?>"><?= e($g['result']) ?></td>
                <td>
                    <?php if ($g['opening_id']): ?>
                        <a href="<?= e(url('/openings/' . $g['opening_id'])) ?>"><?= e($g['opening_name'] ?? 'Дебют') ?></a>
                        <span class="muted"><?= e($g['eco'] ?? '') ?></span>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
                <td><?= e(speed_label($g['speed'])) ?></td>
                <td class="muted"><?= e(format_date($g['played_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$games): ?>
            <tr><td colspan="5" class="muted">Партій не знайдено.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>