<?php
declare(strict_types=1);

/** Profil de l'utilisateur connecté et gestion des utilisateurs (administration). */
final class UserController extends Controller
{
    private const LABELS = [
        'full_name'     => 'Nom complet',
        'email'         => 'Adresse e-mail',
        'phone'         => 'Téléphone',
        'address'       => 'Adresse',
        'role'          => 'Rôle',
        'department_id' => 'Service',
        'password'      => 'Mot de passe',
    ];

    // =========================================================================
    // Profil
    // =========================================================================

    public function profile(): void
    {
        $user = $this->findOr404(User::find((int) auth_id()));
        $this->render('citizen/profile', [
            'title'      => 'Mon profil',
            'user'       => $user,
            'department' => $user['department_id'] ? Department::find((int) $user['department_id']) : null,
            'association' => $user['role'] === 'citizen' ? Association::findByUser((int) $user['id']) : null,
        ]);
    }

    public function updateProfile(): void
    {
        $id = (int) auth_id();
        $data = $this->only(['full_name', 'email', 'phone', 'address']);
        $data['email'] = mb_strtolower($data['email']);
        $v = Validator::make($data, [
            'full_name' => 'required|min:3|max:120',
            'email'     => 'required|email|max:150',
            'phone'     => 'required|phone',
            'address'   => 'required|min:5|max:255',
        ], self::LABELS);
        if (!$v->fails() && User::emailExists($data['email'], $id)) {
            $v->addError('email', msg('auth.email_taken'));
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $data);
        }
        User::update($id, $data);
        $_SESSION['user']['full_name'] = $data['full_name'];
        $_SESSION['user']['email'] = $data['email'];
        flash('success', msg('profile.updated'));
        redirect('/profil');
    }

    public function updatePassword(): void
    {
        $id = (int) auth_id();
        $user = User::find($id);
        $data = [
            'current_password'      => (string) ($_POST['current_password'] ?? ''),
            'password'              => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];
        $v = Validator::make($data, [
            'current_password'      => 'required',
            'password'              => 'required|password',
            'password_confirmation' => 'required|same:password',
        ], ['current_password' => 'Mot de passe actuel', 'password' => 'Nouveau mot de passe', 'password_confirmation' => 'Confirmation']);
        if (!$v->fails() && !password_verify($data['current_password'], $user['password_hash'])) {
            $v->addError('current_password', msg('password.wrong'));
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors());
        }
        User::updatePassword($id, $data['password']);
        session_regenerate_id(true);
        log_activity('Mot de passe modifié', $user['email']);
        flash('success', msg('password.updated'));
        redirect('/profil');
    }

    // =========================================================================
    // Administration des utilisateurs
    // =========================================================================

    public function index(): void
    {
        $filters = ['role' => $this->query('role'), 'active' => $this->query('active'), 'q' => $this->query('q')];
        $roleTitles = ['citizen' => 'Citoyens', 'agent' => 'Agents municipaux', 'admin' => 'Administrateurs'];
        $this->render('admin/users', [
            'title'      => $roleTitles[$filters['role']] ?? 'Utilisateurs',
            'filters'    => $filters,
            'pagination' => User::paginateAdmin($filters, $this->page()),
            'counts'     => User::countByRole(),
        ]);
    }

    public function create(): void
    {
        $this->render('admin/user-form', [
            'title'       => 'Nouvel utilisateur',
            'user'        => null,
            'departments' => Department::options(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validatedUser(null);
        $data['password_hash'] = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        $id = User::create($data);
        log_activity('Utilisateur créé', $data['email'] . ' (' . status_label('role', $data['role']) . ')');
        notify($id, 'Bienvenue sur FixMyCity', 'Votre compte a été créé par l’administration.', '/profil', 'success');
        flash('success', msg('user.created'));
        redirect('/administrateur/utilisateurs');
    }

    public function edit(int $id): void
    {
        $this->render('admin/user-form', [
            'title'       => "Modifier l'utilisateur",
            'user'        => $this->findOr404(User::find($id)),
            'departments' => Department::options(),
        ]);
    }

    public function update(int $id): void
    {
        $user = $this->findOr404(User::find($id));
        $data = $this->validatedUser($user);
        if ($id === auth_id()) {
            if ($data['role'] !== 'admin') {
                flash('error', msg('user.self'));
                redirect_back();
            }
            $data['is_active'] = 1; // un administrateur ne peut pas se désactiver lui-même
        }
        if (($_POST['password'] ?? '') !== '') {
            $data['password_hash'] = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        }
        User::update($id, $data);
        log_activity('Utilisateur modifié', $data['email']);
        flash('success', msg('user.updated'));
        redirect('/administrateur/utilisateurs');
    }

    public function toggle(int $id): void
    {
        $user = $this->findOr404(User::find($id));
        if ($id === auth_id()) {
            flash('error', msg('user.self'));
            redirect_back();
        }
        User::update($id, ['is_active' => (int) $user['is_active'] ? 0 : 1]);
        log_activity((int) $user['is_active'] ? 'Compte désactivé' : 'Compte réactivé', $user['email']);
        flash('success', msg('user.toggled'));
        redirect_back('/administrateur/utilisateurs');
    }

    public function destroy(int $id): void
    {
        $user = $this->findOr404(User::find($id));
        if ($id === auth_id()) {
            flash('error', msg('user.self'));
            redirect_back();
        }
        try {
            User::delete($id);
        } catch (PDOException $e) {
            flash('error', msg('delete.in_use'));
            redirect_back();
        }
        log_activity('Utilisateur supprimé', $user['email']);
        flash('success', msg('user.deleted'));
        redirect_back('/administrateur/utilisateurs');
    }

    /** Validation commune création / modification par l'administrateur. */
    private function validatedUser(?array $existing): array
    {
        $data = $this->only(['full_name', 'email', 'phone', 'address', 'role', 'department_id']);
        $data['email'] = mb_strtolower($data['email']);
        $data['password'] = (string) ($_POST['password'] ?? '');
        $rules = [
            'full_name'     => 'required|min:3|max:120',
            'email'         => 'required|email|max:150',
            'phone'         => 'phone',
            'address'       => 'max:255',
            'role'          => 'required|in:citizen,agent,admin',
            'department_id' => 'integer',
            'password'      => $existing ? 'password' : 'required|password',
        ];
        $v = Validator::make($data, $rules, self::LABELS);
        if (!$v->fails() && User::emailExists($data['email'], $existing ? (int) $existing['id'] : null)) {
            $v->addError('email', msg('auth.email_taken'));
        }
        if ($data['department_id'] !== '' && Department::find((int) $data['department_id']) === null) {
            $v->addError('department_id', 'Service introuvable.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $data);
        }
        return [
            'full_name'     => $data['full_name'],
            'email'         => $data['email'],
            'phone'         => $this->nullable($data['phone']),
            'address'       => $this->nullable($data['address']),
            'role'          => $data['role'],
            'department_id' => $data['role'] === 'agent' && $data['department_id'] !== '' ? (int) $data['department_id'] : null,
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
}
