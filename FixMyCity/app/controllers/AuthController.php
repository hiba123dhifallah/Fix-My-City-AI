<?php
declare(strict_types=1);

/** Connexion, inscription, déconnexion et réinitialisation du mot de passe. */
final class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;

    public function showSignin(): void
    {
        $this->redirectIfLogged();
        $this->render('auth/signin', ['title' => 'Connexion'], 'auth');
    }

    public function signin(): void
    {
        $this->redirectIfLogged();
        $email = mb_strtolower($this->input('email'));
        $password = (string) ($_POST['password'] ?? '');

        if ($this->isLocked()) {
            with_errors([], ['email' => $email]);
            flash('error', msg('auth.too_many'));
            redirect('/connexion');
        }

        $v = Validator::make(['email' => $email, 'password' => $password], [
            'email'    => 'required|email',
            'password' => 'required',
        ], ['email' => 'Adresse e-mail', 'password' => 'Mot de passe']);
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), ['email' => $email]);
        }

        $user = User::findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $this->registerFailure();
            with_errors([], ['email' => $email]);
            flash('error', msg('auth.invalid'));
            redirect('/connexion');
        }
        if (!(int) $user['is_active']) {
            flash('error', msg('auth.inactive'));
            redirect('/connexion');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePassword((int) $user['id'], $password);
        }

        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        login_user($user);
        User::touchLogin((int) $user['id']);
        log_activity('Connexion', $user['email']);
        flash('success', msg('auth.welcome', ['name' => explode(' ', $user['full_name'])[0]]));

        $intended = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        redirect(is_string($intended) && strpos($intended, '/') === 0 && strpos($intended, '//') !== 0 ? $intended : dashboard_path($user['role']));
    }

    public function showSignup(): void
    {
        $this->redirectIfLogged();
        $this->render('auth/signup', ['title' => 'Inscription'], 'auth');
    }

    public function signup(): void
    {
        $this->redirectIfLogged();
        $data = $this->only(['full_name', 'email', 'phone', 'address']);
        $data['email'] = mb_strtolower($data['email']);
        $data['password'] = (string) ($_POST['password'] ?? '');
        $data['password_confirmation'] = (string) ($_POST['password_confirmation'] ?? '');
        $data['terms'] = $_POST['terms'] ?? '';

        $v = Validator::make($data, [
            'full_name'             => 'required|min:3|max:120',
            'email'                 => 'required|email|max:150',
            'phone'                 => 'required|phone',
            'address'               => 'required|min:5|max:255',
            'password'              => 'required|password',
            'password_confirmation' => 'required|same:password',
            'terms'                 => 'accepted',
        ], [
            'full_name'             => 'Nom complet',
            'email'                 => 'Adresse e-mail',
            'phone'                 => 'Téléphone',
            'address'               => 'Adresse',
            'password'              => 'Mot de passe',
            'password_confirmation' => 'Confirmation du mot de passe',
            'terms'                 => 'les conditions d’utilisation',
        ]);
        if (!$v->fails() && User::emailExists($data['email'])) {
            $v->addError('email', msg('auth.email_taken'));
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $data);
        }

        // Le rôle n'est jamais lu depuis le formulaire : toujours « citoyen ».
        $id = User::registerCitizen($data);
        $user = User::find($id);
        login_user($user);
        log_activity('Inscription', $data['email']);
        notify($id, 'Bienvenue sur FixMyCity', 'Votre compte citoyen est prêt. Signalez votre premier problème en quelques clics !', '/citoyen/signaler', 'success');
        flash('success', msg('auth.registered'));
        redirect('/citoyen/tableau-de-bord');
    }

    public function logout(): void
    {
        log_activity('Déconnexion', (string) (auth_user()['email'] ?? ''));
        logout_user();
        flash('success', msg('auth.logout'));
        redirect('/connexion');
    }

    public function showForgot(): void
    {
        $this->render('auth/forgot-password', ['title' => 'Mot de passe oublié', 'resetLink' => $_SESSION['_reset_link'] ?? null], 'auth');
        unset($_SESSION['_reset_link']);
    }

    /**
     * Génère un lien de réinitialisation valable 1 heure.
     * Aucun serveur d'e-mail n'étant configuré sous XAMPP, le lien est affiché
     * à l'écran uniquement en mode développement (voir README).
     */
    public function forgot(): void
    {
        $email = mb_strtolower($this->input('email'));
        $v = Validator::make(['email' => $email], ['email' => 'required|email'], ['email' => 'Adresse e-mail']);
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), ['email' => $email]);
        }

        $user = User::findByEmail($email);
        if ($user !== null && (int) $user['is_active']) {
            $token = bin2hex(random_bytes(32));
            User::setResetToken((int) $user['id'], $token);
            log_activity('Demande de réinitialisation', $email);
            if (APP_ENV === 'development') {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $_SESSION['_reset_link'] = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('/reinitialiser-mot-de-passe?token=' . $token);
            }
        }
        flash('success', msg('auth.reset_sent'));
        redirect('/mot-de-passe-oublie');
    }

    public function showReset(): void
    {
        $token = $this->query('token');
        if ($token === '' || User::findByResetToken($token) === null) {
            flash('error', msg('auth.reset_invalid'));
            redirect('/mot-de-passe-oublie');
        }
        $this->render('auth/reset-password', ['title' => 'Nouveau mot de passe', 'token' => $token], 'auth');
    }

    public function reset(): void
    {
        $token = $this->input('token');
        $user = $token !== '' ? User::findByResetToken($token) : null;
        if ($user === null) {
            flash('error', msg('auth.reset_invalid'));
            redirect('/mot-de-passe-oublie');
        }
        $data = [
            'password'              => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];
        $v = Validator::make($data, [
            'password'              => 'required|password',
            'password_confirmation' => 'required|same:password',
        ], ['password' => 'Nouveau mot de passe', 'password_confirmation' => 'Confirmation']);
        if ($v->fails()) {
            $this->backWithErrors($v->errors());
        }
        User::updatePassword((int) $user['id'], $data['password']);
        User::clearResetToken((int) $user['id']);
        log_activity('Mot de passe réinitialisé', $user['email']);
        flash('success', msg('auth.reset_done'));
        redirect('/connexion');
    }

    // --- Protection contre la force brute (par session) ----------------------

    private function isLocked(): bool
    {
        return isset($_SESSION['login_locked_until']) && $_SESSION['login_locked_until'] > time();
    }

    private function registerFailure(): void
    {
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= self::MAX_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + self::LOCK_SECONDS;
            $_SESSION['login_attempts'] = 0;
        }
    }

    private function redirectIfLogged(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_path());
        }
    }
}
