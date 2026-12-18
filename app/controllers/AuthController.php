<?php
declare(strict_types=1);

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 300;

    private const MAX_RESET_REQUESTS = 3;
    private const RESET_WINDOW_SECONDS = 600;

  

    public function loginForm(): void
    {
        $this->redirectIfLoggedIn();
        $this->render('auth/login', [], 'Вхід');
    }

    public function login(): void
    {
        $this->redirectIfLoggedIn();

        $login = $this->post('login');
        $password = $_POST['password'] ?? '';

        if ($this->tooManyAttempts()) {
            flash('error', 'Забагато невдалих спроб входу. Спробуйте за кілька хвилин.');
            redirect('/login');
        }

        $user = $login !== '' ? User::findByLogin($login) : null;

        // перевірка виконується завжди, щоб час відповіді не видавав, чи існує акаунт
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $valid = is_string($password) && password_verify($password, $hash) && $user !== null;

        if (!$valid) {
            $this->registerFailure();
            with_old(['login' => $login]);
            flash('error', 'Неправильний логін або пароль.');
            redirect('/login');
        }

        if ((int) $user['is_active'] !== 1) {
            flash('error', 'Цей акаунт заблоковано. Зверніться до адміністратора.');
            redirect('/login');
        }

        // за потреби оновлюємо хеш до актуального алгоритму
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::setPassword((int) $user['id'], $password);
        }

        unset($_SESSION['_login_attempts']);
        Auth::login($user);

        flash('success', 'Ви увійшли як ' . $user['username'] . '.');
        redirect('/');
    }

  

    public function registerForm(): void
    {
        $this->redirectIfLoggedIn();
        $this->render('auth/register', [], 'Реєстрація');
    }

    public function register(): void
    {
        $this->redirectIfLoggedIn();

        $username = $this->post('username');
        $email = mb_strtolower($this->post('email'));
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        $errors = collect_errors([
            'username'         => validate_username($username),
            'email'            => validate_email($email),
            'password'         => validate_password($password),
            'password_confirm' => validate_password_confirm($password, $confirm),
        ]);

        if (!isset($errors['username']) && User::usernameExists($username)) {
            $errors['username'] = 'Цей нікнейм уже зайнятий.';
        }

        if (!isset($errors['email']) && User::emailExists($email)) {
            $errors['email'] = 'Користувач з таким email уже зареєстрований.';
        }

        if ($errors) {
            with_errors($errors);
            with_old(['username' => $username, 'email' => $email]);
            redirect('/register');
        }

        $id = User::register($username, $email, $password);
        $user = User::find($id);

        Auth::login($user);
        flash('success', 'Реєстрацію завершено. Вітаємо, ' . $username . '!');
        redirect('/');
    }

  

    public function logout(): void
    {
        Auth::logout();
        Auth::init(); // нова сесія для повідомлення
        flash('success', 'Ви вийшли з системи.');
        redirect('/');
    }

    
    public function forgotForm(): void
    {
        $this->redirectIfLoggedIn();
        $this->render('auth/forgot', [], 'Відновлення пароля');
    }

    public function forgot(): void
    {
        $this->redirectIfLoggedIn();

        $email = mb_strtolower($this->post('email'));

        $error = validate_email($email);
        if ($error !== null) {
            with_errors(['email' => $error]);
            with_old(['email' => $email]);
            redirect('/forgot-password');
        }

        if ($this->tooManyResetRequests()) {
            flash('error', 'Забагато запитів. Спробуйте за кілька хвилин.');
            redirect('/forgot-password');
        }
        $this->registerResetRequest();

        $user = User::findBy('email', $email);

        if ($user !== null && (int) $user['is_active'] === 1) {
            try {
                $token = PasswordReset::createFor((int) $user['id']);
                $link = rtrim((string) Env::get('APP_URL', ''), '/') . '/reset-password/' . $token;
                ResetMailer::sendReset($user['email'], $user['username'], $link);
            } catch (Throwable $e) {
                // помилку відправки не показуємо, щоб не розкрити, чи існує акаунт
                error_log('[' . date('Y-m-d H:i:s') . '] reset: ' . $e->getMessage() . PHP_EOL, 3, ROOT_PATH . '/storage/logs/error.log');
            }
        }

       
        flash('info', 'Якщо акаунт з такою поштою існує, ми надіслали лист із посиланням для скидання пароля.');
        redirect('/login');
    }

    public function resetForm(string $token): void
    {
        if (PasswordReset::findValid($token) === null) {
            flash('error', 'Посилання недійсне або термін його дії закінчився. Запросіть нове.');
            redirect('/forgot-password');
        }

        $this->render('auth/reset', ['token' => $token], 'Новий пароль');
    }

    public function reset(string $token): void
    {
        $record = PasswordReset::findValid($token);

        if ($record === null) {
            flash('error', 'Посилання недійсне або термін його дії закінчився. Запросіть нове.');
            redirect('/forgot-password');
        }

        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        $errors = collect_errors([
            'password'         => validate_password($password),
            'password_confirm' => validate_password_confirm($password, $confirm),
        ]);

        if ($errors) {
            with_errors($errors);
            redirect('/reset-password/' . rawurlencode($token));
        }

        User::setPassword((int) $record['user_id'], $password);
        PasswordReset::markUsed((int) $record['user_id']);
        unset($_SESSION['_login_attempts']);

        flash('success', 'Пароль змінено. Тепер можна увійти з новим паролем.');
        redirect('/login');
    }



    private function redirectIfLoggedIn(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
    }


    private function tooManyAttempts(): bool
    {
        return $this->limitReached('_login_attempts', self::MAX_ATTEMPTS, self::WINDOW_SECONDS);
    }

    private function registerFailure(): void
    {
        $this->hit('_login_attempts');
    }

    /** Обмеження запитів на скидання: не більше 3 за 10 хвилин (у межах сесії) */
    private function tooManyResetRequests(): bool
    {
        return $this->limitReached('_reset_requests', self::MAX_RESET_REQUESTS, self::RESET_WINDOW_SECONDS);
    }

    private function registerResetRequest(): void
    {
        $this->hit('_reset_requests');
    }

    private function limitReached(string $key, int $max, int $window): bool
    {
        $a = $_SESSION[$key] ?? null;

        if ($a === null) {
            return false;
        }

        if (time() - $a['first'] > $window) {
            unset($_SESSION[$key]);
            return false;
        }

        return $a['count'] >= $max;
    }

    private function hit(string $key): void
    {
        $a = $_SESSION[$key] ?? ['count' => 0, 'first' => time()];
        $a['count']++;
        $_SESSION[$key] = $a;
    }
}