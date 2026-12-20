<?php
declare(strict_types=1);

final class RatingService
{
    public const WEIGHTS = ['popularity' => 0.40, 'style' => 0.35, 'balance' => 0.25];

    
    public static function recommend(array $candidates, array $groupShare, int $limit): array
    {
        if ($candidates === []) {
            return [];
        }

        $maxGames = max(array_map(fn(array $c): int => (int) $c['games'], $candidates));
        $maxShare = $groupShare === [] ? 0.0 : (float) max($groupShare);

        $scored = [];

        foreach ($candidates as $c) {
            $games = max(1, (int) $c['games']);
            $group = strtoupper(substr((string) $c['eco'], 0, 1));

            $popularity = $maxGames > 0 ? $games / $maxGames : 0.0;
            $style = $maxShare > 0 ? ((float) ($groupShare[$group] ?? 0.0)) / $maxShare : 0.0;

            $whiteScore = ((int) $c['white_wins'] + 0.5 * (int) $c['draws']) / $games;
            $balance = 1 - 2 * abs($whiteScore - 0.5);

            $c['f_popularity'] = $popularity;
            $c['f_style'] = $style;
            $c['f_balance'] = $balance;
            $c['z'] = self::WEIGHTS['popularity'] * $popularity
                    + self::WEIGHTS['style'] * $style
                    + self::WEIGHTS['balance'] * $balance;

            $scored[] = $c;
        }

        usort($scored, fn(array $a, array $b): int => $b['z'] <=> $a['z']);

        return array_slice($scored, 0, $limit);
    }
}