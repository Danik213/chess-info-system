<?php
declare(strict_types=1);

class OpeningController extends Controller
{
    
    public function index(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $group = strtoupper($this->query('group'));
        $group = isset(Opening::GROUPS[$group]) ? $group : '';
        $search = mb_substr($this->query('q'), 0, 40);
        $playedOnly = $this->query('played') === '1';

        $result = Opening::listing($group, $search, $playedOnly, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Opening::listing($group, $search, $playedOnly, $page, $perPage);
        }

        $this->render('openings/index', [
            'openings'   => $result['rows'],
            'total'      => $result['total'],
            'group'      => $group,
            'search'     => $search,
            'playedOnly' => $playedOnly,
            'page'       => $page,
            'pages'      => $pages,
        ], 'Довідник дебютів');
    }

    
    public function show(string $id): void
    {
        $opening = $this->findOr404(Opening::find((int) $id));
        $openingId = (int) $opening['id'];

        $recent = Game::search(['opening_id' => $openingId], 1, 10);

        $this->render('openings/show', [
            'opening'    => $opening,
            'stats'      => Opening::stats($openingId),
            'topPlayers' => Opening::topPlayers($openingId),
            'games'      => $recent['rows'],
        ], $opening['name']);
    }
}