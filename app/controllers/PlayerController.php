<?php
declare(strict_types=1);

class PlayerController extends Controller
{
    private const LOOKUP_MAX = 10;
    private const LOOKUP_WINDOW = 600;
    private const CHART_MAX_POINTS = 250;

       /** Рейтинг гравців */
    public function index(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $speed = $this->query('speed', 'rapid');
        $search = mb_substr($this->query('q'), 0, 40);
        $platform = $this->query('platform');
        $platform = isset(Player::PLATFORMS[$platform]) ? $platform : '';

        $result = Player::ranking($speed, $search, $this->page(), $perPage, $platform);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Player::ranking($speed, $search, $page, $perPage, $platform);
        }

        $this->render('players/index', [
            'players'  => $result['rows'],
            'total'    => $result['total'],
            'speed'    => $result['speed'],
            'offset'   => $result['offset'],
            'search'   => $search,
            'platform' => $platform,
            'page'     => $page,
            'pages'    => $pages,
        ], 'Рейтинг гравців');
    }

    /** Додати або оновити гравця за ніком з Lichess чи Chess.com */
    public function lookup(): void
    {
        $username = $this->post('username');
        $platform = $this->post('platform', 'lichess');

        if (!isset(Player::PLATFORMS[$platform])) {
            flash('error', 'Оберіть платформу: Lichess або Chess.com.');
            redirect_back('/players');
        }

        $error = validate_nickname($username, true);
        if ($error !== null) {
            flash('error', $error);
            redirect_back('/players');
        }

        if ($this->limitReached()) {
            flash('error', 'Забагато запитів до зовнішніх сервісів. Спробуйте за кілька хвилин.');
            redirect_back('/players');
        }
        $this->registerLookup();

        $platformName = Player::PLATFORMS[$platform];

        try {
            $data = $platform === 'chesscom'
                ? ChessComClient::getUser($username)
                : LichessClient::getUser($username);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect_back('/players');
        }

        if ($data === null) {
            flash('error', 'Гравця «' . $username . '» на ' . $platformName . ' не знайдено або акаунт закрито.');
            redirect_back('/players');
        }

        $id = Player::upsertFromPlatform($data);

       
        if ($platform === 'lichess') {
            try {
                $points = LichessClient::getRatingHistory($data['username']);
                Player::saveRatingHistory($id, $points);
            } catch (Throwable $e) {
                HttpClient::log('rating history: ' . $e->getMessage());
            }
        }

        flash('success', 'Дані гравця ' . $data['username'] . ' оновлено з ' . $platformName . '.');
        redirect('/players/' . $id);
    }

    /** Профіль гравця */
    public function show(string $id): void
    {
        $player = $this->findOr404(Player::find((int) $id));
        $playerId = (int) $player['id'];

        $this->render('players/show', [
            'player'   => $player,
            'openings' => Player::openingStats($playerId),
            'games'    => Player::recentGames($playerId),
            'chart'    => $this->buildChart(Player::chartSeries($playerId)),
        ], $player['username']);
    }
    private function buildChart(array $series): array
    {
        $datasets = [];
        $default = null;
        $best = 0;

        foreach (Player::SPEEDS as $speed) {
            $points = $series[$speed] ?? [];
            $n = count($points);

            if ($n < 2) {
                continue;
            }

            if ($n > $best) {
                $best = $n;
                $default = $speed;
            }

            $data = array_map(
                fn(array $p): array => ['x' => (int) strtotime($p[0]) * 1000, 'y' => $p[1]],
                $this->thin($points)
            );

            $datasets[] = ['speed' => $speed, 'label' => speed_label($speed), 'data' => $data];
        }

        return ['datasets' => $datasets, 'default' => $default, 'count' => $best];
    }
    
    private function thin(array $points): array
    {
        $n = count($points);

        if ($n <= self::CHART_MAX_POINTS) {
            return $points;
        }

        $step = $n / self::CHART_MAX_POINTS;
        $thin = [];

        for ($i = 0; $i < self::CHART_MAX_POINTS; $i++) {
            $thin[] = $points[(int) floor($i * $step)];
        }

        $thin[count($thin) - 1] = $points[$n - 1];

        return $thin;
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
        /** Імпорт останніх партій гравця з його платформи */
    public function importGames(string $id): void
    {
        $player = $this->findOr404(Player::find((int) $id));
        $back = '/players/' . $player['id'];

        if ($this->limitReached()) {
            flash('error', 'Забагато запитів до зовнішніх сервісів. Спробуйте за кілька хвилин.');
            redirect($back);
        }
        $this->registerLookup();

        set_time_limit(120);

        $config = require ROOT_PATH . '/config/app.php';

        try {
            $r = ImportService::importPlayerGames($player, (int) $config['import_limit']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect($back);
        } catch (Throwable $e) {
            HttpClient::log('import: ' . $e->getMessage());
            flash('error', 'Не вдалося імпортувати партії. Спробуйте пізніше.');
            redirect($back);
        }

        if ($r['fetched'] === 0) {
            flash('info', 'Платформа не повернула партій цього гравця (потрібні партії у форматах куля, бліц, рапід чи класика).');
        } else {
            flash('success', 'Знайдено партій: ' . $r['fetched'] . ' · додано нових: ' . $r['added'] . ' · уже були в базі: ' . $r['skipped'] . '.');
        }

        redirect($back);
    }
}