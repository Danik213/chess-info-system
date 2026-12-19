<?php
declare(strict_types=1);

class ClubController extends Controller
{
   
    public function index(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $search = mb_substr($this->query('q'), 0, 40);

        $result = Club::listing($search, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Club::listing($search, $page, $perPage);
        }

        $this->render('clubs/index', [
            'clubs'  => $result['rows'],
            'total'  => $result['total'],
            'search' => $search,
            'page'   => $page,
            'pages'  => $pages,
        ], 'Клуби');
    }

    /** Сторінка клубу */
    public function show(string $id): void
    {
        $club = $this->findOr404(Club::findFull((int) $id));
        $clubId = (int) $club['id'];
        $userId = Auth::id();

        $this->render('clubs/show', [
            'club'        => $club,
            'members'     => Club::members($clubId),
            'tournaments' => Tournament::forClub($clubId),
            'isMember'    => $userId !== null && Club::isMember($clubId, $userId),
            'canManage'   => Auth::canManage((int) $club['owner_id']),
            'canDelete'   => Auth::canDelete((int) $club['owner_id']),
        ], $club['name']);
    }

    public function create(): void
    {
        $this->render('clubs/form', ['club' => null], 'Новий клуб');
    }

    public function store(): void
    {
        [$name, $description, $errors] = $this->validated(0);

        if ($errors) {
            with_errors($errors);
            with_old(['name' => $name, 'description' => $description]);
            redirect('/clubs/create');
        }

        $id = Club::createWithOwner($name, $description !== '' ? $description : null, (int) Auth::id());

        flash('success', 'Клуб створено. Ви його власник.');
        redirect('/clubs/' . $id);
    }

    public function edit(string $id): void
    {
        $club = $this->findOr404(Club::find((int) $id));
        $this->authorize(Auth::canManage((int) $club['owner_id']));

        $this->render('clubs/form', ['club' => $club], 'Редагування клубу');
    }

    public function update(string $id): void
    {
        $club = $this->findOr404(Club::find((int) $id));
        $this->authorize(Auth::canManage((int) $club['owner_id']));

        [$name, $description, $errors] = $this->validated((int) $club['id']);

        if ($errors) {
            with_errors($errors);
            with_old(['name' => $name, 'description' => $description]);
            redirect('/clubs/' . $club['id'] . '/edit');
        }

        Club::update((int) $club['id'], [
            'name'        => $name,
            'description' => $description !== '' ? $description : null,
        ]);

        flash('success', 'Зміни збережено.');
        redirect('/clubs/' . $club['id']);
    }

    public function destroy(string $id): void
    {
        $club = $this->findOr404(Club::find((int) $id));
        $this->authorize(Auth::canDelete((int) $club['owner_id']));

        Club::delete((int) $club['id']);

        flash('success', 'Клуб «' . $club['name'] . '» видалено.');
        redirect('/clubs');
    }

    public function join(string $id): void
    {
        $club = $this->findOr404(Club::find((int) $id));
        $userId = (int) Auth::id();

        if (Club::isMember((int) $club['id'], $userId)) {
            flash('info', 'Ви вже учасник цього клубу.');
        } else {
            Club::addMember((int) $club['id'], $userId);
            flash('success', 'Ви вступили в клуб «' . $club['name'] . '».');
        }

        redirect('/clubs/' . $club['id']);
    }

    public function leave(string $id): void
    {
        $club = $this->findOr404(Club::find((int) $id));
        $userId = (int) Auth::id();

        if ($userId === (int) $club['owner_id']) {
            flash('error', 'Власник не може вийти зі свого клубу. Видаліть клуб, якщо він більше не потрібен.');
        } else {
            Club::removeMember((int) $club['id'], $userId);
            flash('success', 'Ви вийшли з клубу.');
        }

        redirect('/clubs/' . $club['id']);
    }

   
    private function validated(int $exceptId): array
    {
        $name = $this->post('name');
        $description = $this->post('description');

        $errors = collect_errors([
            'name'        => validate_length($name, 'Назва', 3, 80),
            'description' => $description !== '' ? validate_length($description, 'Опис', 1, 2000) : null,
        ]);

        if (!isset($errors['name']) && Club::nameExists($name, $exceptId)) {
            $errors['name'] = 'Клуб із такою назвою вже існує.';
        }

        return [$name, $description, $errors];
    }
}