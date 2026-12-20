<?php
declare(strict_types=1);

/** Аналіз партій гравця для «Шахового паспорта» */
final class PassportService
{
    public const MIN_GAMES = 3;         // мінімум партій у дебюті, щоб робити висновки
    private const LOW_TIME_SHARE = 0.10; // «цейтнот»: у кінці лишилося менше 10% початкового часу
    private const MAX_GAMES = 2000;

    public static function build(array $player): array
    {
        $pid = (int) $player['id'];

        $rows = Database::fetchAll(
            'SELECT result, speed, eco, opening_id, opening_name, clock_initial, termination, played_at,
                    white_player_id, white_time_left, black_time_left
             FROM games
             WHERE white_player_id = ? OR black_player_id = ?
             ORDER BY played_at DESC
             LIMIT ' . self::MAX_GAMES,
            [$pid, $pid]
        );

        $report = [
            'total'     => count($rows),
            'first'     => null,
            'last'      => null,
            'colors'    => ['white' => self::withScore(self::blank()), 'black' => self::withScore(self::blank())],
            'speeds'    => [],
            'weak'      => [],
            'strong'    => [],
            'time'      => ['status' => 'insufficient', 'games' => 0],
            'gaps'      => [],
            'recommend' => [],
        ];

        if ($rows === []) {
            return $report;
        }

        $report['last'] = $rows[0]['played_at'];
        $report['first'] = $rows[count($rows) - 1]['played_at'];

        $colors = ['white' => self::blank(), 'black' => self::blank()];
        $speeds = [];
        $byOpening = [];
        $played = [];
        $groups = [];
        $t = ['games' => 0, 'low' => 0, 'low_points' => 0.0, 'norm' => 0, 'norm_points' => 0.0, 'losses' => 0, 'lost_on_time' => 0];

        foreach ($rows as $r) {
            $isWhite = (int) $r['white_player_id'] === $pid;
            $color = $isWhite ? 'white' : 'black';

            if ($r['result'] === '1/2-1/2') {
                $points = 0.5;
            } else {
                $points = (($r['result'] === '1-0') === $isWhite) ? 1.0 : 0.0;
            }

            self::add($colors[$color], $points);

            if (in_array($r['speed'], Player::SPEEDS, true)) {
                $speeds[$r['speed']] ??= self::blank();
                self::add($speeds[$r['speed']], $points);
            }

            if ($r['opening_id'] !== null) {
                $oid = (int) $r['opening_id'];
                $played[$oid] = true;

                $key = $color . '|' . $oid;
                if (!isset($byOpening[$key])) {
                    $byOpening[$key] = self::blank() + [
                        'opening_id' => $oid,
                        'name'       => $r['opening_name'] ?? 'Дебют',
                        'eco'        => $r['eco'],
                        'color'      => $color,
                    ];
                }
                self::add($byOpening[$key], $points);
            }

            $group = strtoupper(substr((string) $r['eco'], 0, 1));
            if (isset(Opening::GROUPS[$group])) {
                $groups[$group] = ($groups[$group] ?? 0) + 1;
            }

            // часовий тиск
            $init = (int) ($r['clock_initial'] ?? 0);
            $left = $isWhite ? $r['white_time_left'] : $r['black_time_left'];

            if ($init > 0 && $left !== null) {
                $t['games']++;

                if ((int) $left <= $init * self::LOW_TIME_SHARE) {
                    $t['low']++;
                    $t['low_points'] += $points;
                } else {
                    $t['norm']++;
                    $t['norm_points'] += $points;
                }
            }

            if ($points === 0.0) {
                $t['losses']++;

                if (in_array(strtolower((string) $r['termination']), ['outoftime', 'timeout'], true)) {
                    $t['lost_on_time']++;
                }
            }
        }

        $report['colors'] = array_map([self::class, 'withScore'], $colors);
        $report['speeds'] = array_map([self::class, 'withScore'], $speeds);

        // слабкі та сильні дебюти (лише з достатньою кількістю партій)
        $eligible = [];
        foreach ($byOpening as $o) {
            if ($o['games'] >= self::MIN_GAMES) {
                $eligible[] = self::withScore($o);
            }
        }

        $weak = array_filter($eligible, fn(array $o): bool => $o['score'] < 50);
        usort($weak, fn(array $a, array $b): int => [$a['score'], $b['games']] <=> [$b['score'], $a['games']]);
        $report['weak'] = array_slice($weak, 0, 5);

        $strong = array_filter($eligible, fn(array $o): bool => $o['score'] >= 60);
        usort($strong, fn(array $a, array $b): int => [$b['score'], $b['games']] <=> [$a['score'], $a['games']]);
        $report['strong'] = array_slice($strong, 0, 3);

        $report['time'] = self::timeSummary($t);

        // прогалини репертуару та рекомендації: популярні дебюти, яких гравець не грав
        $pool = Database::fetchAll(
            "SELECT o.id, o.eco, o.name, COUNT(*) AS games,
                    SUM(g.result = '1-0') AS white_wins,
                    SUM(g.result = '1/2-1/2') AS draws,
                    SUM(g.result = '0-1') AS black_wins
             FROM games g
             JOIN openings o ON o.id = g.opening_id
             GROUP BY o.id, o.eco, o.name
             HAVING COUNT(*) >= 2
             ORDER BY games DESC, o.eco ASC
             LIMIT 60"
        );

        $candidates = array_values(array_filter($pool, fn(array $o): bool => !isset($played[(int) $o['id']])));

        $withEco = array_sum($groups);
        $groupShare = [];
        foreach ($groups as $letter => $count) {
            $groupShare[$letter] = $count / $withEco;
        }

        $report['gaps'] = array_slice($candidates, 0, 8);
        $report['recommend'] = RatingService::recommend($candidates, $groupShare, 5);

        return $report;
    }

    private static function timeSummary(array $t): array
    {
        $games = $t['games'];

        if ($games < 5) {
            return ['status' => 'insufficient', 'games' => $games];
        }

        $lowShare = (int) round($t['low'] / $games * 100);

        return [
            'status'       => $lowShare >= 30 ? 'bad' : ($lowShare >= 15 ? 'mid' : 'good'),
            'games'        => $games,
            'low'          => $t['low'],
            'low_share'    => $lowShare,
            'low_score'    => $t['low'] > 0 ? (int) round($t['low_points'] / $t['low'] * 100) : null,
            'norm_score'   => $t['norm'] > 0 ? (int) round($t['norm_points'] / $t['norm'] * 100) : null,
            'losses'       => $t['losses'],
            'lost_on_time' => $t['lost_on_time'],
            'lost_share'   => $t['losses'] > 0 ? (int) round($t['lost_on_time'] / $t['losses'] * 100) : 0,
        ];
    }

    private static function blank(): array
    {
        return ['games' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0, 'points' => 0.0];
    }

    private static function add(array &$stat, float $points): void
    {
        $stat['games']++;
        $stat['points'] += $points;

        if ($points === 1.0) {
            $stat['wins']++;
        } elseif ($points === 0.5) {
            $stat['draws']++;
        } else {
            $stat['losses']++;
        }
    }

    /** Додає відсоток набраних очок (перемога 1, нічия 0.5) */
    private static function withScore(array $stat): array
    {
        $stat['score'] = $stat['games'] > 0 ? (int) round($stat['points'] / $stat['games'] * 100) : 0;

        return $stat;
    }
}