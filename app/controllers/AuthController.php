<?php
declare(strict_types=1);

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 300;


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
        Auth::init(); 
        flash('success', 'Ви вийшли з системи.');
        redirect('/');
    }



    private function redirectIfLoggedIn(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
    }

   
    private function tooManyAttempts(): bool
    {
        $a = $_SESSION['_login_attempts'] ?? null;

        if ($a === null) {
            return false;
        }

        if (time() - $a['first'] > self::WINDOW_SECONDS) {
            unset($_SESSION['_login_attempts']);
            return false;
        }

        return $a['count'] >= self::MAX_ATTEMPTS;
    }

    private function registerFailure(): void
    {
        $a = $_SESSION['_login_attempts'] ?? ['count' => 0, 'first' => time()];
        $a['count']++;
        $_SESSION['_login_attempts'] = $a;
    }
}