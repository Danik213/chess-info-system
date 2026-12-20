<?php
/** @var array $report */
/** @var array $selected */
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Шаховий паспорт: <?= e($selected['username']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <style>
        :root {
            --bg: #ffffff; --panel: #ffffff; --panel-2: #f1f1f1; --border: #cfcfcf;
            --text: #111111; --muted: #555555; --accent: #7a5c00; --accent-dark: #5e4600;
            --green: #2e7d46; --danger: #b3382f;
        }
        body { display: block; background: #fff; color: #111; }
        .print-wrap { max-width: 900px; margin: 0 auto; padding: 24px 20px 40px; }
        .card { box-shadow: none; }
        .alert-success { background: #e7f4ec; border-color: #2e7d46; color: #1c4a2b; }
        .alert-error { background: #fbeae8; border-color: #b3382f; color: #6e211b; }
        .alert-info { background: #eaf1fa; border-color: #4a79b5; color: #1f3b61; }
        .badge-win, .badge-loss, .badge-gold { color: #111; }
        a { color: #111; text-decoration: none; }
        .print-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 20px; }
        @media print {
            .no-print { display: none !important; }
            .print-wrap { padding: 0; }
            .card, .alert { break-inside: avoid; }
            body { font-size: 12px; }
        }
    </style>
</head>
<body>
<div class="print-wrap">
    <div class="print-head">
        <div>
            <h1 style="margin-bottom:4px">♞ Шаховий паспорт</h1>
            <p class="muted" style="margin:0">
                <strong><?= e($selected['username']) ?></strong> · <?= e(Player::PLATFORMS[$selected['platform']] ?? '') ?> ·
                сформовано <?= e(date('d.m.Y H:i')) ?>
            </p>
        </div>
        <button type="button" class="btn btn-primary btn-sm no-print" onclick="window.print()">Друкувати / зберегти як PDF</button>
    </div>

    <?php require __DIR__ . '/_report.php'; ?>

    <p class="muted" style="margin-top:28px">
        ChessPassport · дані партій: <?= e(Player::PLATFORMS[$selected['platform']] ?? '') ?> · система не афілійована з цією платформою.
    </p>
</div>
</body>
</html>