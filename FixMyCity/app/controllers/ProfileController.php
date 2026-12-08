<?php
declare(strict_types=1);

/** Profil de l'utilisateur connecté (tous les rôles) : informations personnelles et mot de passe. */
final class ProfileController extends Controller
{
    private const LABELS = [
        'full_name' => 'Nom complet',
        'email'     => 'Adresse e-mail',
        'phone'     => 'Téléphone',
        'address'   => 'Adresse',
    ];

    private const PASSWORD_LABELS = [
        'current_password'      => 'Mot de passe actuel',
        'password'              => 'Nouveau mot de passe',
        'password_confirmation' => 'Confirmation',
    ];

    /** GET /profil : affiche la page de profil. */
    public function show(): void
    {
        $user = $this->findOr404(User::find((int) auth_id()));
        $this->render('citizen/profile', [
            'title'      => 'Mon profil',
            'user'       => $user,
            'department' => $user['department_id'] ? Department::find((int) $user['department_id']) : null,
            'association' => $user['role'] === 'citizen' ? Association::findByUser((int) $user['id']) : null,
        ]);
    }

    /** POST /profil : met à jour les informations personnelles. */
    public function update(): void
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

    /** POST /profil/mot-de-passe : change le mot de passe après vérification de l'actuel. */
    public function updatePassword(): void
    {
        $id = (int) auth_id();
        $user = $this->findOr404(User::find($id));
        $data = [
            'current_password'      => (string) ($_POST['current_password'] ?? ''),
            'password'              => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];
        $v = Validator::make($data, [
            'current_password'      => 'required',
            'password'              => 'required|password',
            'password_confirmation' => 'required|same:password',
        ], self::PASSWORD_LABELS);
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
}
