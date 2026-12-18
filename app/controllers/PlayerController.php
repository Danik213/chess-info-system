<?php
declare(strict_types=1);

class PlayerController extends Controller
{
    private const LOOKUP_MAX = 10;
    private const LOOKUP_WINDOW = 600;

   
    public function index(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $speed = $this->query('speed', 'rapid');
        $search = mb_substr($this->query('q'), 0, 40);

        $result = Player::ranking($speed, $search, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Player::ranking($speed, $search, $page, $perPage);
        }

        $this->render('players/index', [
            'players' => $result['rows'],
            'total'   => $result['total'],
            'speed'   => $result['speed'],
            'offset'  => $result['offset'],
            'search'  => $search,
            'page'    => $page,
            'pages'   => $pages,
        ], 'Рейтинг гравців');
    }

    
    public function show(string $id): void
    {
        $player = $this->findOr404(Player::find((int) $id));
        $playerId = (int) $player['id'];

        $history = Player::ratingHistory($playerId);

        $this->render('players/show', [
            'player'   => $player,
            'openings' => Player::openingStats($playerId),
            'games'    => Player::recentGames($playerId),
            'chart'    => $this->buildChart($history),
        ], $player['username']);
    }

    
    public function lookup(): void
    {
        $username = $this->post('username');

        $error = validate_lichess_username($username, true);
        if ($error !== null) {
            flash('error', $error);
            redirect_back('/players');
        }

        if ($this->limitReached()) {
            flash('error', 'Забагато запитів до Lichess. Спробуйте за кілька хвилин.');
            redirect_back('/players');
        }
        $this->registerLookup();

        try {
            $data = LichessClient::getUser($username);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect_back('/players');
        }

        if ($data === null) {
            flash('error', 'Гравця «' . $username . '» на Lichess не знайдено або акаунт закрито.');
            redirect_back('/players');
        }

        $id = Player::upsertFromLichess($data);

        flash('success', 'Дані гравця ' . $data['username'] . ' оновлено з Lichess.');
        redirect('/players/' . $id);
    }

    /** Дані для графіка: одна лінія на кожен контроль часу */
    private function buildChart(array $history): array
    {
        $labels = [];
        foreach ($history as $h) {
            $labels[] = format_date($h['played_at'], false);
        }

        $datasets = [];
        foreach (Player::SPEEDS as $speed) {
            $values = [];
            $hasData = false;

            foreach ($history as $h) {
                if ($h['speed'] === $speed) {
                    $values[] = $h['rating'];
                    $hasData = true;
                } else {
                    $values[] = null;
                }
            }

            if ($hasData) {
                $datasets[] = ['speed' => $speed, 'label' => speed_label($speed), 'data' => $values];
            }
        }

        return ['labels' => $labels, 'datasets' => $datasets];
    }

    private function limitReached(): bool
    {
        $a = $_SESSION['_lookups'] ?? null;

        if ($a === null) {
            return false;
        }

        if (time() - $a['first'] > self::LOOKUP_WINDOW) {
            unset($_SESSION['_lookups']);
            return false;
        }

        return $a['count'] >= self::LOOKUP_MAX;
    }

    private function registerLookup(): void
    {
        $a = $_SESSION['_lookups'] ?? ['count' => 0, 'first' => time()];
        $a['count']++;
        $_SESSION['_lookups'] = $a;
    }
}