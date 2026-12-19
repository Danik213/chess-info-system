<?php
declare(strict_types=1);
final class ImportService
{

    public static function importPlayerGames(array $player, int $limit): array
    {
        $games = $player['platform'] === 'chesscom'
            ? ChessComClient::getGames($player['external_id'], $limit)
            : LichessClient::getGames($player['external_id'], $limit);

        return self::importGames($player['platform'], $games);
    }

    
    public static function importGames(string $platform, array $games): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        $added = 0;
        $skipped = 0;
        $cache = [];

        try {
            foreach ($games as $g) {
                $whiteId = self::playerId($platform, $g['white'], $cache);
                $blackId = self::playerId($platform, $g['black'], $cache);

                if ($whiteId === $blackId) {
                    $skipped++;
                    continue;
                }

                [$whiteLeft, $blackLeft] = self::lastClocks($g['clocks']);

                $inserted = Game::insertIgnore([
                    'platform'        => $platform,
                    'external_id'     => $g['external_id'],
                    'white_player_id' => $whiteId,
                    'black_player_id' => $blackId,
                    'result'          => $g['result'],
                    'speed'           => $g['speed'],
                    'clock_initial'   => $g['clock_initial'],
                    'clock_increment' => $g['clock_increment'],
                    'white_time_left' => $whiteLeft,
                    'black_time_left' => $blackLeft,
                    'white_rating'    => $g['white']['rating'],
                    'black_rating'    => $g['black']['rating'],
                    'opening_id'      => Opening::resolve($g['eco'], $g['opening']),
                    'opening_name'    => $g['opening'] !== null ? mb_substr($g['opening'], 0, 150) : null,
                    'eco'             => $g['eco'] !== null ? mb_substr($g['eco'], 0, 4) : null,
                    'moves'           => $g['moves'],
                    'termination'     => mb_substr((string) $g['termination'], 0, 30),
                    'played_at'       => date('Y-m-d H:i:s', $g['played_at'] > 0 ? $g['played_at'] : time()),
                ]);

                $inserted ? $added++ : $skipped++;
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return ['fetched' => count($games), 'added' => $added, 'skipped' => $skipped];
    }

    
    private static function playerId(string $platform, array $side, array &$cache): int
    {
        $key = $platform . '|' . $side['external_id'];

        if (!isset($cache[$key])) {
            $cache[$key] = Player::ensureStub($platform, $side['external_id'], $side['username'], $side['title']);
        }

        return $cache[$key];
    }


    private static function lastClocks(array $clocks): array
    {
        $n = count($clocks);

        if ($n === 0) {
            return [null, null];
        }

        $whiteIndex = $n % 2 === 1 ? $n - 1 : $n - 2;
        $blackIndex = $n % 2 === 0 ? $n - 1 : $n - 2;

        $at = fn(int $i): ?int => $i >= 0 ? max(0, (int) round($clocks[$i])) : null;

        return [$at($whiteIndex), $at($blackIndex)];
    }
}