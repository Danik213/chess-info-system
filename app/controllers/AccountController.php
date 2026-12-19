<?php
declare(strict_types=1);

class AccountController extends Controller
{
    

    public function profile(): void
    {
        $user = $this->currentUser();

        $this->render('account/profile', [
            'user'    => $user,
            'players' => Player::forUser((int) $user['id']),
        ], 'Мій профіль');
    }

   
    public function update(): void
    {
        $user = $this->currentUser();
        $id = (int) $user['id'];

        $email = mb_strtolower($this->post('email'));
        $lichess = $this->post('lichess_username');
        $chesscom = $this->post('chesscom_username');

        $errors = collect_errors([
            'email'             => validate_email($email),
            'lichess_username'  => validate_nickname($lichess),
            'chesscom_username' => validate_nickname($chesscom),
        ]);

        if (!isset($errors['email']) && User::emailTakenByOther($email, $id)) {
            $errors['email'] = 'Цей email уже використовується іншим акаунтом.';
        }

        if ($errors) {
            with_errors($errors);
            with_old(['email' => $email, 'lichess_username' => $lichess, 'chesscom_username' => $chesscom]);
            redirect('/account');
        }

        User::update($id, [
            'email'             => $email,
            'lichess_username'  => $lichess !== '' ? $lichess : null,
            'chesscom_username' => $chesscom !== '' ? $chesscom : null,
        ]);

        Auth::refresh(User::find($id) ?? $user);

        flash('success', 'Профіль збережено.');
        redirect('/account');
    }

    public function changePassword(): void
    {
        $user = $this->currentUser();

        if (!Throttle::attempt('password_change', 5, 600)) {
            flash('error', 'Забагато спроб зміни пароля. Спробуйте за кілька хвилин.');
            redirect('/account');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = collect_errors([
            'current_password' => password_verify($current, $user['password_hash']) ? null : 'Поточний пароль неправильний.',
            'password'         => validate_password($new),
            'password_confirm' => validate_password_confirm($new, $confirm),
        ]);

        if (!isset($errors['password']) && !isset($errors['current_password']) && $new === $current) {
            $errors['password'] = 'Новий пароль має відрізнятися від поточного.';
        }

        if ($errors) {
            with_errors($errors);
            redirect('/account#password');
        }

        User::setPassword((int) $user['id'], $new);
        session_regenerate_id(true);
        Throttle::reset('password_change');

        flash('success', 'Пароль змінено.');
        redirect('/account');
    }

    

    public function importForm(): void
    {
        $config = require ROOT_PATH . '/config/app.php';

        $this->render('account/import', [
            'user'  => $this->currentUser(),
            'limit' => (int) $config['import_limit'],
        ], 'Імпорт партій');
    }

    /** Імпорт партій власного акаунта з обраної платформи */
    public function import(): void
    {
        $user = $this->currentUser();
        $platform = $this->post('platform');

        if (!isset(Player::PLATFORMS[$platform])) {
            flash('error', 'Оберіть платформу.');
            redirect('/account/import');
        }

        $nick = (string) ($platform === 'chesscom' ? $user['chesscom_username'] : $user['lichess_username']);

        if ($nick === '') {
            flash('error', 'Спершу вкажіть свій нікнейм на ' . Player::PLATFORMS[$platform] . ' у профілі.');
            redirect('/account');
        }

        if (!Throttle::attempt('import', 6, 600)) {
            flash('error', 'Забагато імпортів. Спробуйте за кілька хвилин.');
            redirect('/account/import');
        }

        set_time_limit(120);
        $config = require ROOT_PATH . '/config/app.php';

        try {
            $data = $platform === 'chesscom' ? ChessComClient::getUser($nick) : LichessClient::getUser($nick);

            if ($data === null) {
                flash('error', 'Акаунт «' . $nick . '» на ' . Player::PLATFORMS[$platform] . ' не знайдено або його закрито.');
                redirect('/account/import');
            }

            $playerId = Player::upsertFromPlatform($data);
            Player::linkToUser($playerId, (int) $user['id']);

            $r = ImportService::importPlayerGames(Player::find($playerId), (int) $config['import_limit']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/account/import');
        } catch (Throwable $e) {
            HttpClient::log('account import: ' . $e->getMessage());
            flash('error', 'Не вдалося імпортувати партії. Спробуйте пізніше.');
            redirect('/account/import');
        }

        if ($r['fetched'] === 0) {
            flash('info', 'Платформа не повернула партій (потрібні партії у форматах куля, бліц, рапід чи класика).');
        } else {
            flash('success', 'Знайдено партій: ' . $r['fetched'] . ' · додано нових: ' . $r['added'] . ' · уже були в базі: ' . $r['skipped'] . '.');
        }

        redirect('/players/' . $playerId);
    }

    /** Імпорт однієї партії Lichess за посиланням */
    public function importGame(): void
    {
        $this->currentUser();

        $gameId = $this->lichessGameId($this->post('url'));

        if ($gameId === null) {
            flash('error', 'Вставте посилання на партію Lichess, наприклад https://lichess.org/abcd1234.');
            redirect('/account/import');
        }

        if (!Throttle::attempt('import_game', 20, 600)) {
            flash('error', 'Забагато запитів. Спробуйте за кілька хвилин.');
            redirect('/account/import');
        }

        try {
            $game = LichessClient::getGame($gameId);

            if ($game === null) {
                flash('error', 'Партію не знайдено або її тип не підтримується (потрібна стандартна партія двох зареєстрованих гравців).');
                redirect('/account/import');
            }

            ImportService::importGames('lichess', [$game]);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/account/import');
        } catch (Throwable $e) {
            HttpClient::log('import game: ' . $e->getMessage());
            flash('error', 'Не вдалося імпортувати партію. Спробуйте пізніше.');
            redirect('/account/import');
        }

        $row = Game::findByExternal('lichess', $game['external_id']);

        redirect($row !== null ? '/games/' . $row['id'] : '/games');
    }

    

    public function games(): void
    {
        $user = $this->currentUser();

        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $result = SavedGame::forUser((int) $user['id'], $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = SavedGame::forUser((int) $user['id'], $page, $perPage);
        }

        $this->render('account/games', [
            'rows'  => $result['rows'],
            'total' => $result['total'],
            'page'  => $page,
            'pages' => $pages,
        ], 'Мої партії');
    }

    public function saveNote(string $id): void
    {
        $user = $this->currentUser();
        $gameId = (int) $id;

        $this->findOr404(SavedGame::findFor((int) $user['id'], $gameId));

        $note = $this->post('note');

        if (mb_strlen($note) > 2000) {
            flash('error', 'Нотатка занадто довга (не більше 2000 символів).');
            redirect_back('/account/games');
        }

        SavedGame::upsert((int) $user['id'], $gameId, $note !== '' ? $note : null);

        flash('success', 'Нотатку збережено.');
        redirect_back('/account/games');
    }

    public function removeSaved(string $id): void
    {
        $user = $this->currentUser();

        SavedGame::remove((int) $user['id'], (int) $id);

        flash('success', 'Партію прибрано зі збережених.');
        redirect_back('/account/games');
    }

   
    public function clubs(): void
    {
        $user = $this->currentUser();

        $this->render('account/clubs', [
            'clubs'  => Club::forUser((int) $user['id']),
            'userId' => (int) $user['id'],
        ], 'Мої клуби');
    }

   
    private function currentUser(): array
    {
        $user = User::find((int) Auth::id());

        if ($user === null || (int) $user['is_active'] !== 1) {
            Auth::logout();
            Auth::init();
            flash('error', 'Сесію завершено. Увійдіть знову.');
            redirect('/login');
        }

        return $user;
    }

    /** id партії Lichess із посилання або самого id (8 символів) */
    private function lichessGameId(string $input): ?string
    {
        $input = trim($input);

        if (preg_match('#lichess\.org/(?:game/export/|embed/game/|embed/)?([A-Za-z0-9]{8})(?![A-Za-z0-9])#', $input, $m)) {
            return $m[1];
        }

        if (preg_match('/^[A-Za-z0-9]{8}(?:[A-Za-z0-9]{4})?$/', $input)) {
            return substr($input, 0, 8);
        }

        return null;
    }
}