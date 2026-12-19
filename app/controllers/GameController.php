<?php
declare(strict_types=1);

class GameController extends Controller
{
   
    public function index(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $filters = [
            'speed'      => $this->query('speed'),
            'result'     => $this->query('result'),
            'platform'   => $this->query('platform'),
            'q'          => mb_substr($this->query('q'), 0, 40),
            'opening_id' => $this->queryInt('opening'),
            'player_id'  => $this->queryInt('player'),
        ];

        $result = Game::search($filters, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Game::search($filters, $page, $perPage);
        }

        $this->render('games/index', [
            'games'   => $result['rows'],
            'total'   => $result['total'],
            'filters' => $filters,
            'opening' => $filters['opening_id'] ? Opening::find($filters['opening_id']) : null,
            'player'  => $filters['player_id'] ? Player::find($filters['player_id']) : null,
            'page'    => $page,
            'pages'   => $pages,
        ], 'Партії');
    }

    
    public function show(string $id): void
    {
        $game = $this->findOr404(Game::findFull((int) $id));
        $gameId = (int) $game['id'];

        $moves = preg_split('/\s+/', trim((string) $game['moves'])) ?: [];

        $this->render('games/show', [
            'game'     => $game,
            'moves'    => array_values(array_filter($moves, fn($m) => $m !== '')),
            'comments' => Comment::forGame($gameId),
            'saved'    => Auth::check() ? SavedGame::findFor((int) Auth::id(), $gameId) : null,
        ], $game['white_name'] . ' — ' . $game['black_name']);
    }

   
    public function save(string $id): void
    {
        $game = $this->findOr404(Game::find((int) $id));
        $back = '/games/' . $game['id'];

        $note = $this->post('note');

        if (mb_strlen($note) > 2000) {
            flash('error', 'Нотатка занадто довга (не більше 2000 символів).');
            redirect($back . '#note');
        }

        SavedGame::upsert((int) Auth::id(), (int) $game['id'], $note !== '' ? $note : null);

        flash('success', 'Партію збережено у ваші партії.');
        redirect($back . '#note');
    }

   
    public function comment(string $id): void
    {
        $game = $this->findOr404(Game::find((int) $id));
        $back = '/games/' . $game['id'] . '#comments';

        $body = $this->post('body');
        $error = validate_length($body, 'Коментар', 2, 1000);

        if ($error !== null) {
            flash('error', $error);
            redirect($back);
        }

        Comment::create([
            'game_id' => (int) $game['id'],
            'user_id' => (int) Auth::id(),
            'body'    => $body,
        ]);

        flash('success', 'Коментар додано.');
        redirect($back);
    }
}