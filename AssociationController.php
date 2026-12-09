<?php
declare(strict_types=1);

/** Module 4 — Associations locales. */
final class AssociationController extends Controller
{
    private const LABELS = [
        'name' => "Nom de l'association", 'description' => 'Description', 'domain' => "Domaine d'action",
        'address' => 'Adresse', 'phone' => 'Téléphone', 'email' => 'E-mail', 'founded_date' => 'Date de création',
    ];

    public function index(): void
    {
        $q = $this->query('q');
        $domain = $this->query('domain');
        $this->render('associations/index', [
            'title'          => 'Associations',
            'q'              => $q,
            'domain'         => $domain,
            'domains'        => Association::domains(),
            'pagination'     => Association::paginateApproved($q, $domain, $this->page()),
            'myAssociation'  => has_role('citizen') ? Association::findByUser((int) auth_id()) : null,
        ]);
    }

    /** Fiche publique : uniquement les associations validées (sauf responsable / admin). */
    public function show(int $id): void
    {
        $association = $this->findOr404(Association::findDetailed($id));
        $isManager = (int) $association['user_id'] === auth_id();
        if ($association['status'] !== 'approved' && !$isManager && !has_role('admin')) {
            abort(404);
        }
        $this->render('associations/details', [
            'title'       => $association['name'],
            'association' => $association,
            'activities'  => Association::activities($id),
            'campaigns'   => DonationCampaign::forAssociation($id, true),
            'isManager'   => $isManager,
        ]);
    }

    public function create(): void
    {
        if ($existing = Association::findByUser((int) auth_id())) {
            flash('info', msg('association.exists'));
            redirect('/associations/mon-espace');
        }
        $this->render('associations/register', ['title' => 'Inscrire une association', 'association' => null]);
    }

    public function store(): void
    {
        if (Association::findByUser((int) auth_id())) {
            flash('error', msg('association.exists'));
            redirect('/associations/mon-espace');
        }
        $data = $this->validated(null);
        if (!isset($_POST['certify'])) {
            $this->backWithErrors(['certify' => 'Vous devez certifier être habilité à représenter cette association.'], $_POST);
        }
        [$logo, $error] = upload_image($_FILES['logo'] ?? null, 'associations');
        if ($error) {
            $this->backWithErrors(['logo' => $error], $_POST);
        }
        $data['logo'] = $logo;
        $data['user_id'] = auth_id();
        $data['status'] = 'pending';
        Association::create($data);

        Notification::notifyMany(User::idsByRole('admin'), 'Association à valider', 'Nouvelle demande : ' . $data['name'], '/administrateur/associations?status=pending', 'warning');
        log_activity("Demande d'inscription d'association", $data['name']);
        flash('success', msg('association.submitted'));
        redirect('/associations/mon-espace');
    }

    /** Espace de gestion du responsable de l'association. */
    public function dashboard(): void
    {
        $association = Association::findByUser((int) auth_id());
        if ($association === null) {
            redirect('/associations/inscription');
        }
        $id = (int) $association['id'];
        $this->render('associations/dashboard', [
            'title'         => 'Mon association',
            'association'   => $association,
            'activities'    => Association::activities($id),
            'campaigns'     => DonationCampaign::forAssociation($id),
            'contributions' => Donation::forAssociation($id),
        ]);
    }

    public function update(): void
    {
        $association = $this->ownAssociation();
        $data = $this->validated($association);
        [$logo, $error] = upload_image($_FILES['logo'] ?? null, 'associations');
        if ($error) {
            $this->backWithErrors(['logo' => $error], $_POST);
        }
        if ($logo !== null) {
            delete_upload($association['logo']);
            $data['logo'] = $logo;
        }
        // Une association refusée qui corrige son dossier repasse en validation.
        if ($association['status'] === 'rejected') {
            $data['status'] = 'pending';
            $data['rejection_reason'] = null;
            Notification::notifyMany(User::idsByRole('admin'), 'Association à revalider', $data['name'], '/administrateur/associations?status=pending', 'warning');
        }
        Association::update((int) $association['id'], $data);
        flash('success', msg('association.updated'));
        redirect('/associations/mon-espace');
    }

    public function storeActivity(): void
    {
        $association = $this->ownAssociation(true);
        $data = $this->only(['title', 'description', 'activity_date', 'location']);
        $v = Validator::make($data, [
            'title'         => 'required|min:5|max:150',
            'description'   => 'required|min:10|max:3000',
            'activity_date' => 'date',
            'location'      => 'max:255',
        ], ['title' => 'Titre', 'description' => 'Description', 'activity_date' => 'Date', 'location' => 'Lieu']);
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        Association::addActivity((int) $association['id'], [
            'title'         => $data['title'],
            'description'   => $data['description'],
            'activity_date' => $this->nullable($data['activity_date']),
            'location'      => $this->nullable($data['location']),
        ]);
        log_activity('Activité associative publiée', $association['name'] . ' — ' . $data['title']);
        flash('success', msg('activity.added'));
        redirect('/associations/mon-espace#activites');
    }

    public function destroyActivity(int $id): void
    {
        $association = $this->ownAssociation();
        $activity = $this->findOr404(Association::findActivity($id));
        $this->denyUnless((int) $activity['association_id'] === (int) $association['id']);
        Association::deleteActivity($id);
        flash('success', msg('activity.deleted'));
        redirect('/associations/mon-espace#activites');
    }

    // =========================================================================
    // Administration : validation des associations
    // =========================================================================

    public function adminIndex(): void
    {
        $filters = ['status' => $this->query('status'), 'q' => $this->query('q')];
        $this->render('admin/associations', [
            'title'      => 'Associations',
            'filters'    => $filters,
            'pagination' => Association::paginateAdmin($filters, $this->page()),
            'counts'     => Association::countByStatus(),
        ]);
    }

    public function updateStatus(int $id): void
    {
        $association = $this->findOr404(Association::find($id));
        $status = $this->input('status');
        $reason = $this->input('reason');
        if (!array_key_exists($status, status_map('association'))) {
            flash('error', msg('form.invalid'));
            redirect_back();
        }
        if ($status === 'rejected' && $reason === '') {
            flash('error', 'Veuillez indiquer le motif du refus.');
            redirect_back();
        }
        Association::update($id, [
            'status'           => $status,
            'rejection_reason' => $status === 'rejected' ? mb_substr($reason, 0, 255) : null,
            'validated_at'     => $status === 'approved' ? date('Y-m-d H:i:s') : $association['validated_at'],
        ]);
        $messages = [
            'approved'  => ['Association validée', 'Votre association « ' . $association['name'] . ' » est validée et visible publiquement.', 'success'],
            'rejected'  => ['Association refusée', 'Votre demande pour « ' . $association['name'] . ' » a été refusée. Motif : ' . $reason, 'error'],
            'suspended' => ['Association suspendue', 'Votre association « ' . $association['name'] . ' » a été suspendue.', 'warning'],
            'pending'   => ['Association en revue', 'Votre association « ' . $association['name'] . ' » est repassée en validation.', 'info'],
        ];
        [$title, $message, $type] = $messages[$status];
        notify((int) $association['user_id'], $title, $message, '/associations/mon-espace', $type);
        log_activity('Association : ' . status_label('association', $status), $association['name']);
        flash('success', msg('association.status'));
        redirect_back('/administrateur/associations');
    }

    // =========================================================================

    private function ownAssociation(bool $mustBeApproved = false): array
    {
        $association = Association::findByUser((int) auth_id());
        if ($association === null) {
            abort(404);
        }
        if ($mustBeApproved && $association['status'] !== 'approved') {
            flash('error', msg('association.not_approved'));
            redirect('/associations/mon-espace');
        }
        return $association;
    }

    private function validated(?array $existing): array
    {
        $data = $this->only(['name', 'description', 'domain', 'address', 'phone', 'email', 'founded_date']);
        $v = Validator::make($data, [
            'name'         => 'required|min:3|max:150',
            'description'  => 'required|min:30|max:5000',
            'domain'       => 'required|max:100',
            'address'      => 'required|max:255',
            'phone'        => 'required|phone',
            'email'        => 'required|email|max:150',
            'founded_date' => 'date',
        ], self::LABELS);
        if ($data['founded_date'] !== '' && $data['founded_date'] > date('Y-m-d')) {
            $v->addError('founded_date', 'La date de création ne peut pas être dans le futur.');
        }
        if (!$v->fails() && Association::nameExists($data['name'], $existing ? (int) $existing['id'] : null)) {
            $v->addError('name', 'Une association porte déjà ce nom.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        $data['email'] = mb_strtolower($data['email']);
        $data['founded_date'] = $this->nullable($data['founded_date']);
        return $data;
    }
}
