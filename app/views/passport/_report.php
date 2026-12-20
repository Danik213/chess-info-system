<?php
/** @var array $report */
/** @var array $selected */

$colorName = ['white' => 'білими', 'black' => 'чорними'];
$time = $report['time'];
?>

<section class="grid grid-4">
    <div class="card stat">
        <div class="stat-value"><?= (int) $report['total'] ?></div>
        <div class="stat-label">партій проаналізовано</div>
    </div>
    <div class="card stat">
        <div class="stat-value"><?= (int) ($report['colors']['white']['score'] ?? 0) ?>%</div>
        <div class="stat-label">очок білими (<?= (int) $report['colors']['white']['games'] ?> парт.)</div>
    </div>
    <div class="card stat">
        <div class="stat-value"><?= (int) ($report['colors']['black']['score'] ?? 0) ?>%</div>
        <div class="stat-label">очок чорними (<?= (int) $report['colors']['black']['games'] ?> парт.)</div>
    </div>
    <div class="card stat">
        <div class="stat-value" style="font-size:1.3rem">
            <?= e(format_date($report['first'], false)) ?><br>— <?= e(format_date($report['last'], false)) ?>
        </div>
        <div class="stat-label">період партій</div>
    </div>
</section>

<?php if ($report['total'] < 10): ?>
    <div class="alert alert-info section">Партій мало (менше 10), тому висновки орієнтовні. Імпортуйте більше партій для точнішого аналізу.</div>
<?php endif; ?>

<?php if ($report['speeds']): ?>
<section class="card section">
    <h2>Результати за форматами</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Формат</th><th class="num">Партій</th><th class="num">Перемог</th><th class="num">Нічиїх</th><th class="num">Поразок</th><th class="num">Очок</th></tr></thead>
            <tbody>
            <?php foreach ($report['speeds'] as $speed => $s): ?>
                <tr>
                    <td><?= e(speed_label($speed)) ?></td>
                    <td class="num"><?= (int) $s['games'] ?></td>
                    <td class="num"><?= (int) $s['wins'] ?></td>
                    <td class="num"><?= (int) $s['draws'] ?></td>
                    <td class="num"><?= (int) $s['losses'] ?></td>
                    <td class="num"><strong><?= (int) $s['score'] ?>%</strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="card section">
    <h2>Слабкі місця в дебютах</h2>
    <p class="muted">Дебюти, у яких ви набираєте менше половини очок (враховуються дебюти від <?= PassportService::MIN_GAMES ?> партій).</p>

    <?php if ($report['weak']): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Дебют</th><th>Колір</th><th class="num">Партій</th><th class="num">В / Н / П</th><th class="num">Очок</th></tr></thead>
                <tbody>
                <?php foreach ($report['weak'] as $o): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/openings/' . $o['opening_id'])) ?>"><?= e($o['name']) ?></a>
                            <span class="muted"><?= e($o['eco'] ?? '') ?></span>
                        </td>
                        <td><?= e($colorName[$o['color']]) ?></td>
                        <td class="num"><?= (int) $o['games'] ?></td>
                        <td class="num"><?= (int) $o['wins'] ?> / <?= (int) $o['draws'] ?> / <?= (int) $o['losses'] ?></td>
                        <td class="num"><span class="badge badge-loss"><?= (int) $o['score'] ?>%</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">Слабких дебютів не виявлено: або їх немає, або партій у кожному дебюті ще замало.</p>
    <?php endif; ?>

    <?php if ($report['strong']): ?>
        <h3 style="margin-top:22px">Сильні сторони</h3>
        <div class="table-wrap">
            <table>
                <tbody>
                <?php foreach ($report['strong'] as $o): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/openings/' . $o['opening_id'])) ?>"><?= e($o['name']) ?></a>
                            <span class="muted"><?= e($o['eco'] ?? '') ?></span>
                        </td>
                        <td><?= e($colorName[$o['color']]) ?></td>
                        <td class="num"><?= (int) $o['games'] ?> парт.</td>
                        <td class="num"><span class="badge badge-win"><?= (int) $o['score'] ?>%</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card section">
    <h2>Часовий тиск</h2>

    <?php if ($time['status'] === 'insufficient'): ?>
        <p class="muted">Недостатньо партій з даними про час на годиннику (потрібно щонайменше 5, є <?= (int) $time['games'] ?>).</p>
    <?php else: ?>
        <?php
        $alert = ['good' => 'alert-success', 'mid' => 'alert-info', 'bad' => 'alert-error'][$time['status']];
        $verdict = [
            'good' => 'Ви рідко потрапляєте в сильний цейтнот.',
            'mid'  => 'Цейтнот трапляється помітно часто: варто швидше проходити знайомі позиції дебюту.',
            'bad'  => 'Цейтнот у кожній третій партії й частіше. Це може бути однією з причин втрат: тренуйте швидке прийняття рішень і розподіл часу.',
        ][$time['status']];
        ?>
        <div class="alert <?= $alert ?>"><?= e($verdict) ?></div>

        <ul>
            <li>Партій, що завершились із запасом менше 10% часу: <strong><?= (int) $time['low'] ?> з <?= (int) $time['games'] ?></strong> (<?= (int) $time['low_share'] ?>%).</li>
            <?php if ($time['low_score'] !== null && $time['norm_score'] !== null): ?>
                <li>Очки в таких партіях: <strong><?= (int) $time['low_score'] ?>%</strong>, в інших: <strong><?= (int) $time['norm_score'] ?>%</strong>.</li>
            <?php endif; ?>
            <li>Поразок за часом: <strong><?= (int) $time['lost_on_time'] ?> з <?= (int) $time['losses'] ?></strong> (<?= (int) $time['lost_share'] ?>% усіх поразок).</li>
        </ul>
    <?php endif; ?>
</section>

<section class="card section">
    <h2>Прогалини репертуару</h2>
    <p class="muted">Популярні в нашій базі дебюти, яких у ваших партіях ще не було.</p>

    <?php if ($report['gaps']): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Дебют</th><th class="num">Партій у базі</th></tr></thead>
                <tbody>
                <?php foreach ($report['gaps'] as $g): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/openings/' . $g['id'])) ?>"><?= e($g['name']) ?></a>
                            <span class="muted"><?= e($g['eco']) ?></span>
                        </td>
                        <td class="num"><?= (int) $g['games'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">Ви вже грали всі дебюти, які трапляються в базі кілька разів, або база ще замала для порівняння.</p>
    <?php endif; ?>
</section>

<section class="card section">
    <h2>Рекомендовані дебюти для вивчення</h2>

    <?php if ($report['recommend']): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Дебют</th>
                        <th class="num" title="Поширеність у базі">f₁</th>
                        <th class="num" title="Відповідність вашому стилю">f₂</th>
                        <th class="num" title="Збалансованість результатів">f₃</th>
                        <th class="num">Z</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($report['recommend'] as $i => $r): ?>
                    <tr>
                        <td>
                            <?= $i + 1 ?>.
                            <a href="<?= e(url('/openings/' . $r['id'])) ?>"><?= e($r['name']) ?></a>
                            <span class="muted"><?= e($r['eco']) ?></span>
                        </td>
                        <td class="num"><?= e(number_format($r['f_popularity'], 2, '.', '')) ?></td>
                        <td class="num"><?= e(number_format($r['f_style'], 2, '.', '')) ?></td>
                        <td class="num"><?= e(number_format($r['f_balance'], 2, '.', '')) ?></td>
                        <td class="num"><strong><?= e(number_format($r['z'], 2, '.', '')) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="muted" style="margin-bottom:0">
            Z = <?= e(number_format(RatingService::WEIGHTS['popularity'], 2, '.', '')) ?>·f₁
            + <?= e(number_format(RatingService::WEIGHTS['style'], 2, '.', '')) ?>·f₂
            + <?= e(number_format(RatingService::WEIGHTS['balance'], 2, '.', '')) ?>·f₃, де
            f₁ — поширеність дебюту в базі, f₂ — відповідність вашому стилю (ECO-групи, які ви граєте найчастіше),
            f₃ — збалансованість результатів дебюту (чим ближче до 50%, тим безпечніше вчити).
            Усі показники нормовані до [0; 1].
        </p>
    <?php else: ?>
        <p class="muted">Поки що недостатньо даних для рекомендацій: потрібні дебюти, які трапляються в базі щонайменше двічі.</p>
    <?php endif; ?>
</section>