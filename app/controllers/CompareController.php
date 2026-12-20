<?php
declare(strict_types=1);

class CompareController extends Controller
{
    private const RATING_MIN = 800;
    private const RATING_MAX = 3500;
    private const MIN_COLOR_GAMES = 3;

    public function index(): void
    {
        $aId = $this->queryInt('a');
        $bId = $this->queryInt('b');

        $error = null;
        $cmp = null;

        if ($aId > 0 && $bId > 0) {
            if ($aId === $bId) {
                $error = 'Оберіть двох різних гравців.';
            } else {
                $a = Player::find($aId);
                $b = Player::find($bId);

                if ($a === null || $b === null) {
                    $error = 'Одного з гравців не знайдено.';
                } else {
                    $cmp = $this->compare($a, $b);
                }
            }
        }

        $this->render('compare/index', [
            'options' => Player::selectable([$aId, $bId]),
            'aId'     => $aId,
            'bId'     => $bId,
            'error'   => $error,
            'cmp'     => $cmp,
        ], 'Порівняння гравців');
    }

    private function compare(array $a, array $b): array
    {
        $ma = $this->metrics($a);
        $mb = $this->metrics($b);

        $aId = (int) $a['id'];
        $bId = (int) $b['id'];

        $labels = ['Куля', 'Бліц', 'Рапід', 'Класика', '% перемог', 'Білими', 'Чорними'];

        return [
            'a'     => $ma,
            'b'     => $mb,
            'chart' => [
                'labels'   => $labels,
                'datasets' => [$this->dataset($ma), $this->dataset($mb)],
            ],
            'h2h'      => Game::headToHead($aId, $bId),
            'h2hGames' => Game::search(['versus' => [$aId, $bId]], 1, 5)['rows'],
        ];
    }

  
    private function metrics(array $p): array
    {
        $local = Player::localStats((int) $p['id']);
        $total = (int) $p['games_total'];

        $score = fn(float $points, int $games): ?int => $games >= self::MIN_COLOR_GAMES
            ? (int) round($points / $games * 100)
            : null;

        return [
            'player'      => $p,
            'ratings'     => [
                'bullet'    => $p['rating_bullet'] !== null ? (int) $p['rating_bullet'] : null,
                'blitz'     => $p['rating_blitz'] !== null ? (int) $p['rating_blitz'] : null,
                'rapid'     => $p['rating_rapid'] !== null ? (int) $p['rating_rapid'] : null,
                'classical' => $p['rating_classical'] !== null ? (int) $p['rating_classical'] : null,
            ],
            'games_total' => $total,
            'win'         => $total > 0 ? percent((int) $p['wins'], $total) : null,
            'draw'        => $total > 0 ? percent((int) $p['draws'], $total) : null,
            'loss'        => $total > 0 ? percent((int) $p['losses'], $total) : null,
            'white'       => $score($local['white_points'], $local['white_games']),
            'black'       => $score($local['black_points'], $local['black_games']),
            'local_games' => $local['white_games'] + $local['black_games'],
        ];
    }

   
    private function dataset(array $m): array
    {
        $normalize = function (?int $rating): ?float {
            if ($rating === null) {
                return null;
            }

            $v = ($rating - self::RATING_MIN) / (self::RATING_MAX - self::RATING_MIN) * 100;

            return round(max(0, min(100, $v)), 1);
        };

        $r = $m['ratings'];

        $data = [
            $normalize($r['bullet']),
            $normalize($r['blitz']),
            $normalize($r['rapid']),
            $normalize($r['classical']),
            $m['win'],
            $m['white'] !== null ? (float) $m['white'] : null,
            $m['black'] !== null ? (float) $m['black'] : null,
        ];

        $pct = fn($v): string => $v === null ? '—' : (string) $v . '%';

        $raw = [
            $r['bullet'] !== null ? (string) $r['bullet'] : '—',
            $r['blitz'] !== null ? (string) $r['blitz'] : '—',
            $r['rapid'] !== null ? (string) $r['rapid'] : '—',
            $r['classical'] !== null ? (string) $r['classical'] : '—',
            $pct($m['win']),
            $pct($m['white']),
            $pct($m['black']),
        ];

        return ['label' => $m['player']['username'], 'data' => $data, 'raw' => $raw];
    }
}