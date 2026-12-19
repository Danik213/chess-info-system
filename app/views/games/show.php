<?php
/** @var array $game */
/** @var array $moves */
/** @var array $comments */
/** @var array|null $saved */

$platformName = Player::PLATFORMS[$game['platform']] ?? $game['platform'];

$timeControl = '—';
if ($game['clock_initial'] !== null) {
    $init = (int) $game['clock_initial'];
    $timeControl = ($init % 60 === 0 ? (string) ($init / 60) : $init . 'с') . '+' . (int) $game['clock_increment'];
}

$termination = termination_label((string) $game['termination']);
?>
<div class="game-head">
    <h1>
        <?= e($game['white_name']) ?> <span class="muted">—</span> <?= e($game['black_name']) ?>
    </h1>
    <p class="muted">
        <span class="badge"><?= e($platformName) ?></span>
        <?= e(speed_label($game['speed'])) ?> <?= e($timeControl) ?> ·
        <?= e(format_date($game['played_at'])) ?>
        <?php if ($game['platform'] === 'lichess'): ?>
            · <a href="https://lichess.org/<?= e(rawurlencode($game['external_id'])) ?>" target="_blank" rel="noopener">Партія на Lichess ↗</a>
        <?php endif; ?>
    </p>
</div>

<div class="game-layout">
    <div>
        <div class="board-player">
            <span class="piece-dot dot-black"></span>
            <a href="<?= e(url('/players/' . $game['black_player_id'])) ?>"><?= e($game['black_name']) ?></a>
            <?php if ($game['black_title']): ?><span class="badge badge-gold"><?= e($game['black_title']) ?></span><?php endif; ?>
            <span class="muted"><?= $game['black_rating'] ? (int) $game['black_rating'] : '' ?></span>
        </div>

        <div class="board" id="board"
             data-moves="<?= e(json_encode($moves, JSON_UNESCAPED_UNICODE)) ?>"></div>

        <div class="board-player">
            <span class="piece-dot dot-white"></span>
            <a href="<?= e(url('/players/' . $game['white_player_id'])) ?>"><?= e($game['white_name']) ?></a>
            <?php if ($game['white_title']): ?><span class="badge badge-gold"><?= e($game['white_title']) ?></span><?php endif; ?>
            <span class="muted"><?= $game['white_rating'] ? (int) $game['white_rating'] : '' ?></span>
        </div>

        <div class="board-controls">
            <button type="button" class="btn btn-outline btn-sm" data-act="start" title="На початок">⏮</button>
            <button type="button" class="btn btn-outline btn-sm" data-act="prev" title="Назад (←)">◀</button>
            <button type="button" class="btn btn-outline btn-sm" data-act="next" title="Вперед (→)">▶</button>
            <button type="button" class="btn btn-outline btn-sm" data-act="end" title="У кінець">⏭</button>
            <button type="button" class="btn btn-outline btn-sm" data-act="flip" title="Перевернути дошку">⇅</button>
        </div>
    </div>

    <div class="card">
        <h2>Ходи</h2>
        <div class="move-list" id="moveList"></div>
        <p class="muted" id="plyInfo" style="margin:12px 0 0"></p>

        <hr class="sep">

        <p style="margin:0">
            <strong><?= e(result_label($game['result'])) ?></strong>
            <span class="muted">(<?= e($game['result']) ?>)</span>
            <?php if ($termination !== ''): ?><span class="muted"> · <?= e($termination) ?></span><?php endif; ?>
        </p>
        <?php if ($game['opening_id']): ?>
            <p style="margin:8px 0 0">
                Дебют:
                <a href="<?= e(url('/openings/' . $game['opening_id'])) ?>"><?= e($game['opening_name'] ?? 'Дебют') ?></a>
                <span class="muted"><?= e($game['eco'] ?? '') ?></span>
            </p>
        <?php endif; ?>
        <?php if ($game['white_time_left'] !== null && $game['black_time_left'] !== null): ?>
            <p class="muted" style="margin:8px 0 0">
                Залишок часу в кінці: білі <?= (int) $game['white_time_left'] ?> с, чорні <?= (int) $game['black_time_left'] ?> с.
            </p>
        <?php endif; ?>
    </div>
</div>

<section class="card section" id="note">
    <h2>Мої нотатки</h2>
    <?php if (Auth::check()): ?>
        <form action="<?= e(url('/games/' . $game['id'] . '/save')) ?>" method="post">
            <?= Csrf::field() ?>
            <div class="form-group">
                <textarea name="note" maxlength="2000" placeholder="Що важливого в цій партії?"><?= e($saved['note'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <?= $saved ? 'Оновити нотатку' : 'Зберегти партію' ?>
            </button>
            <?php if ($saved): ?><span class="muted"> Партія вже у ваших збережених.</span><?php endif; ?>
        </form>
    <?php else: ?>
        <p class="muted">
            <a href="<?= e(url('/login')) ?>">Увійдіть</a>, щоб зберігати партії й робити нотатки.
        </p>
    <?php endif; ?>
</section>

<section class="card section" id="comments">
    <h2>Коментарі (<?= count($comments) ?>)</h2>

    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <div><strong><?= e($c['username']) ?></strong> <span class="muted"><?= e(format_date($c['created_at'])) ?></span></div>
            <div><?= nl2br(e($c['body'])) ?></div>
        </div>
    <?php endforeach; ?>
    <?php if (!$comments): ?><p class="muted">Коментарів поки немає.</p><?php endif; ?>

    <?php if (Auth::check()): ?>
        <form action="<?= e(url('/games/' . $game['id'] . '/comments')) ?>" method="post" style="margin-top:18px">
            <?= Csrf::field() ?>
            <div class="form-group">
                <label for="body">Ваш коментар</label>
                <textarea id="body" name="body" maxlength="1000" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Додати коментар</button>
        </form>
    <?php else: ?>
        <p class="muted" style="margin-top:14px">
            <a href="<?= e(url('/login')) ?>">Увійдіть</a>, щоб коментувати.
        </p>
    <?php endif; ?>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/chess.js/0.10.3/chess.min.js"></script>
<script src="<?= e(asset('js/board.js')) ?>"></script>