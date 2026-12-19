<?php
declare(strict_types=1);

class TournamentController extends Controller
{
   
    public function show(string $id): void
    {
        $tournament = $this->findOr404(Tournament::findFull((int) $id));

        $this->render('tournaments/show', [
            'tournament' => $tournament,
            'results'    => Tournament::results((int) $tournament['id']),
            'canManage'  => Auth::canManage((int) $tournament['club_owner_id']),
        ], $tournament['name']);
    }

    public function create(string $id): void
    {
        $club = $this->managedClub((int) $id);

        $this->render('tournaments/create', ['club' => $club], 'Новий турнір');
    }

    public function store(string $id): void
    {
        $club = $this->managedClub((int) $id);

        $name = $this->post('name');
        $date = $this->post('start_date');

        $errors = collect_errors([
            'name'       => validate_length($name, 'Назва', 3, 100),
            'start_date' => validate_date($date, 'Дата початку'),
        ]);

        if ($errors) {
            with_errors($errors);
            with_old(['name' => $name, 'start_date' => $date]);
            redirect('/clubs/' . $club['id'] . '/tournaments/create');
        }

        $tournamentId = Tournament::create([
            'club_id'    => (int) $club['id'],
            'name'       => $name,
            'start_date' => $date,
            'status'     => 'planned',
            'created_by' => (int) Auth::id(),
        ]);

        flash('success', 'Турнір створено.');
        redirect('/tournaments/' . $tournamentId);
    }

    public function edit(string $id): void
    {
        $tournament = $this->managedTournament((int) $id);
        $tournamentId = (int) $tournament['id'];

        $byUser = [];
        foreach (Tournament::results($tournamentId) as $r) {
            $byUser[(int) $r['user_id']] = $r;
        }

       
        $oldResults = $_SESSION['_old_results'] ?? null;
        unset($_SESSION['_old_results']);

        $this->render('tournaments/edit', [
            'tournament' => $tournament,
            'members'    => Club::members((int) $tournament['club_id']),
            'byUser'     => $byUser,
            'oldResults' => is_array($oldResults) ? $oldResults : [],
        ], 'Редагування турніру');
    }

    public function update(string $id): void
    {
        $tournament = $this->managedTournament((int) $id);
        $tournamentId = (int) $tournament['id'];
        $back = '/tournaments/' . $tournamentId . '/edit';

        $name = $this->post('name');
        $date = $this->post('start_date');
        $status = $this->post('status');

        $errors = collect_errors([
            'name'       => validate_length($name, 'Назва', 3, 100),
            'start_date' => validate_date($date, 'Дата початку'),
            'status'     => validate_in($status, array_keys(Tournament::STATUSES), 'Статус'),
        ]);

        $games = is_array($_POST['games'] ?? null) ? $_POST['games'] : [];
        $points = is_array($_POST['points'] ?? null) ? $_POST['points'] : [];

        [$rows, $resultError] = $this->parseResults(Club::members((int) $tournament['club_id']), $games, $points);

        if ($resultError !== null) {
            $errors['results'] = $resultError;
        }

        if ($errors) {
            with_errors($errors);
            with_old(['name' => $name, 'start_date' => $date, 'status' => $status]);
            $_SESSION['_old_results'] = ['games' => $games, 'points' => $points];
            redirect($back);
        }

        Tournament::update($tournamentId, ['name' => $name, 'start_date' => $date, 'status' => $status]);
        Tournament::saveResults($tournamentId, $rows);

        flash('success', 'Турнір збережено.');
        redirect('/tournaments/' . $tournamentId);
    }

    public function destroy(string $id): void
    {
        $tournament = $this->managedTournament((int) $id);

        Tournament::delete((int) $tournament['id']);

        flash('success', 'Турнір видалено.');
        redirect('/clubs/' . $tournament['club_id']);
    }

   
    private function managedClub(int $clubId): array
    {
        $club = $this->findOr404(Club::find($clubId));
        $this->authorize(Auth::canManage((int) $club['owner_id']));

        return $club;
    }

    private function managedTournament(int $id): array
    {
        $tournament = $this->findOr404(Tournament::findFull($id));
        $this->authorize(Auth::canManage((int) $tournament['club_owner_id']));

        return $tournament;
    }

    
    private function parseResults(array $members, array $games, array $points): array
    {
        $rows = [];

        foreach ($members as $member) {
            $uid = (int) $member['id'];
            $g = trim((string) ($games[$uid] ?? ''));
            $p = str_replace(',', '.', trim((string) ($points[$uid] ?? '')));

            if ($g === '' && $p === '') {
                continue;
            }

            $name = $member['username'];

            if (!preg_match('/^\d{1,3}$/', $g)) {
                return [[], "Гравець {$name}: кількість партій має бути цілим числом."];
            }

            if (!preg_match('/^\d{1,3}(\.[05])?$/', $p)) {
                return [[], "Гравець {$name}: очки мають бути цілими або з половинкою (наприклад, 2.5)."];
            }

            if ((float) $p > (int) $g) {
                return [[], "Гравець {$name}: очок не може бути більше, ніж партій."];
            }

            $rows[$uid] = ['games' => (int) $g, 'points' => (float) $p];
        }

        return [$rows, null];
    }
}