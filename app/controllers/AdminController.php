<?php
declare(strict_types=1);

class AdminController extends Controller
{
    
    public function users(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $search = mb_substr($this->query('q'), 0, 40);
        $role = $this->query('role');
        $role = in_array($role, User::ROLES, true) ? $role : '';

        $result = User::listing($search, $role, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = User::listing($search, $role, $page, $perPage);
        }

        $this->render('admin/users', [
            'users'  => $result['rows'],
            'total'  => $result['total'],
            'search' => $search,
            'role'   => $role,
            'page'   => $page,
            'pages'  => $pages,
        ], 'Користувачі');
    }

    public function setRole(string $id): void
    {
        $target = $this->targetUser((int) $id);

        $role = $this->post('role');
        $error = validate_in($role, User::ROLES, 'Роль');

        if ($error !== null) {
            flash('error', $error);
            redirect_back('/admin/users');
        }

        User::update((int) $target['id'], ['role' => $role]);

        flash('success', 'Роль користувача ' . $target['username'] . ' змінено на «' . role_label($role) . '».');
        redirect_back('/admin/users');
    }

    public function toggleActive(string $id): void
    {
        $target = $this->targetUser((int) $id);
        $active = (int) $target['is_active'] === 1;

        User::update((int) $target['id'], ['is_active' => $active ? 0 : 1]);

        flash('success', 'Користувача ' . $target['username'] . ($active ? ' заблоковано.' : ' розблоковано.'));
        redirect_back('/admin/users');
    }

    /** Користувач, над яким дозволено виконувати дію (не вона сама) */
    private function targetUser(int $id): array
    {
        $target = $this->findOr404(User::find($id));

        if ((int) $target['id'] === (int) Auth::id()) {
            flash('error', 'Не можна змінювати власну роль чи блокувати власний акаунт.');
            redirect_back('/admin/users');
        }

        return $target;
    }

   

    public function openings(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $group = strtoupper($this->query('group'));
        $group = isset(Opening::GROUPS[$group]) ? $group : '';
        $search = mb_substr($this->query('q'), 0, 40);

        $result = Opening::listing($group, $search, false, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Opening::listing($group, $search, false, $page, $perPage);
        }

        $this->render('admin/openings', [
            'openings' => $result['rows'],
            'total'    => $result['total'],
            'group'    => $group,
            'search'   => $search,
            'page'     => $page,
            'pages'    => $pages,
        ], 'Довідник дебютів (адмін)');
    }

    public function openingStore(): void
    {
        [$data, $errors] = $this->validatedOpening(0);

        if ($errors) {
            with_errors($errors);
            with_old($data);
            redirect('/admin/openings');
        }

        Opening::create($data);

        flash('success', 'Дебют «' . $data['name'] . '» додано.');
        redirect('/admin/openings');
    }

    public function openingUpdate(string $id): void
    {
        $opening = $this->findOr404(Opening::find((int) $id));

        [$data, $errors] = $this->validatedOpening((int) $opening['id']);

        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect_back('/admin/openings');
        }

        Opening::update((int) $opening['id'], $data);

        flash('success', 'Дебют «' . $data['name'] . '» оновлено.');
        redirect_back('/admin/openings');
    }

    public function openingDelete(string $id): void
    {
        $opening = $this->findOr404(Opening::find((int) $id));

        // у партій зв'язок скидається (FOREIGN KEY ... ON DELETE SET NULL), самі партії лишаються
        Opening::delete((int) $opening['id']);

        flash('success', 'Дебют «' . $opening['name'] . '» видалено з довідника.');
        redirect_back('/admin/openings');
    }

   
    private function validatedOpening(int $exceptId): array
    {
        $eco = strtoupper($this->post('eco'));
        $name = $this->post('name');
        $moves = $this->post('moves');
        $description = $this->post('description');

        $errors = collect_errors([
            'eco'         => preg_match('/^[A-E]\d\d$/', $eco) ? null : 'Код ECO: літера A-E і дві цифри, наприклад B90.',
            'name'        => validate_length($name, 'Назва', 3, 150),
            'moves'       => $moves !== '' ? validate_length($moves, 'Ходи', 1, 255) : null,
            'description' => $description !== '' ? validate_length($description, 'Опис', 1, 2000) : null,
        ]);

        if (!isset($errors['eco']) && !isset($errors['name']) && Opening::exists($eco, $name, $exceptId)) {
            $errors['name'] = 'Дебют із таким кодом і назвою вже є в довіднику.';
        }

        $data = [
            'eco'         => $eco,
            'name'        => $name,
            'moves'       => $moves !== '' ? $moves : null,
            'description' => $description !== '' ? $description : null,
        ];

        return [$data, $errors];
    }

    
    public function syncForm(): void
    {
        $results = $_SESSION['_sync_results'] ?? null;
        unset($_SESSION['_sync_results']);

        $stubs = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM players WHERE games_total = 0 AND rating_bullet IS NULL AND rating_blitz IS NULL
             AND rating_rapid IS NULL AND rating_classical IS NULL'
        );
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM players');

        $this->render('admin/sync', [
            'results'  => is_array($results) ? $results : null,
            'counters' => [
                'players'  => $total,
                'profiles' => $total - $stubs,
                'stubs'    => $stubs,
                'games'    => (int) Database::fetchValue('SELECT COUNT(*) FROM games'),
                'openings' => (int) Database::fetchValue('SELECT COUNT(*) FROM openings'),
            ],
            'max' => SyncService::MAX_PER_RUN,
        ], 'Оновлення даних');
    }

    public function sync(): void
    {
        $scope = $this->post('scope') === 'stubs' ? 'stubs' : 'profiles';
        $platform = $this->post('platform');
        $count = (int) $this->post('count', '3');
        $withGames = $this->post('with_games') === '1';

        if (!Throttle::attempt('admin_sync', 10, 600)) {
            flash('error', 'Забагато запусків оновлення. Спробуйте за кілька хвилин.');
            redirect('/admin/sync');
        }

        set_time_limit(300);

        $_SESSION['_sync_results'] = SyncService::run($scope, $platform, $count, $withGames);

        redirect('/admin/sync');
    }

    

    public function reports(): void
    {
        $view = $this->query('view');
        $reports = [];

        if ($view !== '') {
            if (!isset(ReportService::TYPES[$view])) {
                $this->abort(404);
            }

            $reports[$view] = ReportService::build($view, 1000);
        } else {
            foreach (array_keys(ReportService::TYPES) as $type) {
                $reports[$type] = ReportService::build($type, 10);
            }
        }

        $this->render('admin/reports', ['view' => $view, 'reports' => $reports], 'Звіти');
    }

    public function reportCsv(string $type): void
    {
        if (!isset(ReportService::TYPES[$type])) {
            $this->abort(404);
        }

        $report = ReportService::build($type, 50000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report-' . $type . '-' . date('Y-m-d') . '.csv"');

        echo "\xEF\xBB\xBF"; // BOM, щоб Excel правильно читав кирилицю

        $out = fopen('php://output', 'w');
        fputcsv($out, $report['columns'], ';');

        foreach ($report['rows'] as $row) {
            fputcsv($out, array_map([ReportService::class, 'csvCell'], $row), ';');
        }

        fclose($out);
        exit;
    }
}