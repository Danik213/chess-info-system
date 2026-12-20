<?php
declare(strict_types=1);


final class SyncService
{
    public const MAX_PER_RUN = 5;

    public static function run(string $scope, string $platform, int $count, bool $withGames): array
    {
        $count = max(1, min(self::MAX_PER_RUN, $count));
        $players = Player::stale($scope, $platform, $count);

        $config = require ROOT_PATH . '/config/app.php';
        $pause = (int) ($config['lichess_pause'] ?? 1);

        $report = [];

        foreach ($players as $i => $p) {
            if ($i > 0 && $pause > 0) {
                sleep($pause);
            }

            $row = ['player' => $p, 'status' => 'updated', 'added' => null, 'message' => null];

            try {
                $data = $p['platform'] === 'chesscom'
                    ? ChessComClient::getUser($p['external_id'])
                    : LichessClient::getUser($p['external_id']);

                if ($data === null) {
                    Player::touch((int) $p['id']);
                    $row['status'] = 'not_found';
                } else {
                    Player::upsertFromPlatform($data);

                    if ($withGames) {
                        $r = ImportService::importPlayerGames(Player::find((int) $p['id']), (int) $config['import_limit']);
                        $row['added'] = $r['added'];
                    }
                }
            } catch (RuntimeException $e) {
                // платформа обмежила запити або недоступна: далі не тиснемо
                $row['status'] = 'error';
                $row['message'] = $e->getMessage();
                $report[] = $row;
                break;
            } catch (Throwable $e) {
                HttpClient::log('sync: ' . $e->getMessage());
                $row['status'] = 'error';
                $row['message'] = 'Внутрішня помилка під час оновлення.';
            }

            $report[] = $row;
        }

        return $report;
    }
}