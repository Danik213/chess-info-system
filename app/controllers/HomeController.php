<?php
declare(strict_types=1);

class HomeController extends Controller
{
    public function index(): void
    {
        $stats = [
            'players'  => (int) Database::fetchValue('SELECT COUNT(*) FROM players'),
            'games'    => (int) Database::fetchValue('SELECT COUNT(*) FROM games'),
            'openings' => (int) Database::fetchValue('SELECT COUNT(*) FROM openings'),
            'clubs'    => (int) Database::fetchValue('SELECT COUNT(*) FROM clubs'),
        ];

        $topPlayers = Database::fetchAll(
            'SELECT id, username, title, country, rating_rapid, rating_blitz, games_total, wins
             FROM players
             ORDER BY COALESCE(rating_rapid, rating_blitz, 0) DESC
             LIMIT 5'
        );

        $latestGames = Database::fetchAll(
            'SELECT g.id, g.result, g.speed, g.opening_name, g.played_at,
                    w.username AS white_name, b.username AS black_name
             FROM games g
             JOIN players w ON w.id = g.white_player_id
             JOIN players b ON b.id = g.black_player_id
             ORDER BY g.played_at DESC
             LIMIT 5'
        );

        $this->render('home/index', compact('stats', 'topPlayers', 'latestGames'));
    }
}