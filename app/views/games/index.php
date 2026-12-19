<?php
/** @var array $games */
/** @var int $total */
/** @var array $filters */
/** @var array|null $opening */
/** @var array|null $player */
/** @var int $page */
/** @var int $pages */
?>
<h1>Партії</h1>

<?php if ($opening || $player): ?>
    <p class="muted">
        Фільтр:
        <?php if ($opening): ?>дебют «<?= e($opening['name']) ?>»<?php endif; ?>
        <?php if ($player): ?>гравець <?= e($player['username']) ?><?php endif; ?>
        · <a href="<?= e(url('/games')) ?>">скинути</a>
    </p>
<?php endif; ?>

<form method="get" class="filters card">
    <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Нікнейм гравця" maxlength="40">

    <select name="speed">
        <option value="">Усі формати</option>
        <?php foreach (Player::SPEEDS as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['speed'] === $s ? 'selected' : '' ?>><?= e(speed_label($s)) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="result">
        <option value="">Усі результати</option>
        <?php foreach (['1-0', '0-1', '1/2-1/2'] as $r): ?>
            <option value="<?= e($r) ?>" <?= $filters['result'] === $r ? 'selected' : '' ?>><?= e(result_label($r)) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="platform">
        <option value="">Усі платформи</option>
        <?php foreach (Player::PLATFORMS as $key => $name): ?>
            <option value="<?= e($key) ?>" <?= $filters['platform'] === $key ? 'selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>

    <?php if ($filters['opening_id']): ?><input type="hidden" name="opening" value="<?= (int) $filters['opening_id'] ?>"><?php endif; ?>
    <?php if ($filters['player_id']): ?><input type="hidden" name="player" value="<?= (int) $filters['player_id'] ?>"><?php endif; ?>

    <button type="submit" class="btn btn-primary btn-sm">Знайти</button>
    <a href="<?= e(url('/games')) ?>" class="btn btn-outline btn-sm">Скинути</a>
</form>

<div class="card">
    <?php require __DIR__ . '/../partials/games_table.php'; ?>
    <p class="muted" style="margin:14px 0 0">Усього: <?= (int) $total ?></p>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</div>