<?php
declare(strict_types=1);

/** Module 1 — Réclamations citoyennes (espace citoyen, agent et administrateur). */
final class ComplaintController extends Controller
{
    private const LABELS = [
        'title'       => 'Titre',
        'description' => 'Description',
        'category_id' => 'Catégorie',
        'location'    => 'Adresse ou emplacement',
        'priority'    => 'Priorité',
    ];

    // =========================================================================
    // Espace citoyen
    // =========================================================================

    public function index(): void
    {
        $filters = ['status' => $this->query('status'), 'category' => $this->query('category'), 'q' => $this->query('q')];
        $this->render('citizen/complaints', [
            'title'      => 'Mes réclamations',
            'filters'    => $filters,
            'pagination' => Complaint::paginateForUser((int) auth_id(), $filters, $this->page()),
            'categories' => Category::options(),
            'stats'      => Complaint::statsForUser((int) auth_id()),
        ]);
    }

    public function create(): void
    {
        $this->render('citizen/add-complaint', [
            'title'      => 'Signaler un problème',
            'complaint'  => null,
            'draft'      => $this->aiDraft((int) $this->query('analyse')),
            'categories' => Category::options(),
            'useMap'     => true,
        ]);
    }

    public function store(): void
    {
        $data = $this->validated();
        [$photo, $error] = upload_image($_FILES['photo'] ?? null, 'complaints');
        if ($error) {
            $this->backWithErrors(['photo' => $error], $_POST);
        }
        // Réclamation issue de l'assistant IA : priorité suggérée et photo analysée (si aucune autre photo).
        $draft = $this->aiDraft((int) $this->input('ai_analysis'));
        if ($draft !== null) {
            $data['priority'] = $draft['priority'];
            if ($photo === null && $draft['photo']) {
                $photo = copy_upload($draft['photo'], 'complaints');
            }
        }
        $data['photo'] = $photo;

        $category = Category::find((int) $data['category_id']);
        $data['department_id'] = $category['department_id'] ?? null;

        $result = Complaint::submit($data, (int) auth_id());
        log_activity('Réclamation créée', $result['reference']);

        Notification::notifyMany(
            User::agentIdsForDepartment($data['department_id'] !== null ? (int) $data['department_id'] : null),
            'Nouvelle réclamation',
            sprintf('%s — %s (%s)', $result['reference'], $data['title'], $category['name'] ?? ''),
            '/agent/reclamations/' . $result['id'],
            'info'
        );

        flash('success', msg('complaint.created', ['ref' => $result['reference']]));
        redirect('/citoyen/reclamations/' . $result['id']);
    }

    public function show(int $id): void
    {
        $complaint = $this->ownComplaint($id);
        $this->render('citizen/complaint-details', [
            'title'     => $complaint['reference'],
            'complaint' => $complaint,
            'responses' => Response::forComplaint($id),
            'history'   => Complaint::history($id),
            'useMap'    => $complaint['latitude'] !== null,
        ]);
    }

    public function edit(int $id): void
    {
        $complaint = $this->ownComplaint($id);
        $this->ensureEditable($complaint);
        $this->render('citizen/add-complaint', [
            'title'      => 'Modifier ma réclamation',
            'complaint'  => $complaint,
            'categories' => Category::options(),
            'useMap'     => true,
        ]);
    }

    public function update(int $id): void
    {
        $complaint = $this->ownComplaint($id);
        $this->ensureEditable($complaint);
        $data = $this->validated();

        [$photo, $error] = upload_image($_FILES['photo'] ?? null, 'complaints');
        if ($error) {
            $this->backWithErrors(['photo' => $error], $_POST);
        }
        if ($photo !== null) {
            delete_upload($complaint['photo']);
            $data['photo'] = $photo;
        } elseif (isset($_POST['remove_photo'])) {
            delete_upload($complaint['photo']);
            $data['photo'] = null;
        }
        $category = Category::find((int) $data['category_id']);
        $data['department_id'] = $category['department_id'] ?? null;

        Complaint::update($id, $data);
        log_activity('Réclamation modifiée', $complaint['reference']);
        flash('success', msg('complaint.updated'));
        redirect('/citoyen/reclamations/' . $id);
    }

    public function destroy(int $id): void
    {
        $complaint = $this->ownComplaint($id);
        $this->ensureEditable($complaint);
        Complaint::delete($id);
        delete_upload($complaint['photo']);
        log_activity('Réclamation supprimée', $complaint['reference']);
        flash('success', msg('complaint.deleted'));
        redirect('/citoyen/reclamations');
    }

    // =========================================================================
    // Espace agent (et administrateur)
    // =========================================================================

    public function agentIndex(): void
    {
        $filters = [
            'status'   => $this->query('status'),
            'category' => $this->query('category'),
            'priority' => $this->query('priority'),
            'q'        => $this->query('q'),
            'mine'     => $this->query('mine'),
        ];
        $this->render('agent/complaints', [
            'title'      => 'Réclamations',
            'filters'    => $filters,
            'pagination' => Complaint::paginateForAgent(auth_user(), $filters, $this->page()),
            'categories' => Category::options(),
        ]);
    }

    public function agentShow(int $id): void
    {
        $complaint = $this->findOr404(Complaint::findDetailed($id));
        $user = auth_user();
        $this->denyUnless(Complaint::agentCanView($complaint, $user));
        $this->render('agent/complaint-details', [
            'title'       => $complaint['reference'],
            'complaint'   => $complaint,
            'responses'   => Response::forComplaint($id),
            'history'     => Complaint::history($id),
            'canManage'   => Complaint::agentCanManage($complaint, $user),
            'departments' => Department::options(),
            'agents'      => has_role('admin') ? User::agents() : [],
            'useMap'      => $complaint['latitude'] !== null,
        ]);
    }

    public function updateStatus(int $id): void
    {
        $complaint = $this->managedComplaint($id);
        $status = $this->input('status');
        $note = $this->input('note');
        $priority = $this->input('priority');

        $v = Validator::make(['status' => $status, 'note' => $note, 'priority' => $priority], [
            'status'   => 'required|in:' . implode(',', array_keys(status_map('complaint'))),
            'note'     => 'max:255',
            'priority' => 'in:' . implode(',', array_keys(status_map('priority'))),
        ], ['status' => 'Statut', 'note' => 'Commentaire', 'priority' => 'Priorité']);
        if ($status === 'rejected' && $note === '') {
            $v->addError('note', 'Veuillez indiquer le motif du refus.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }

        if ($priority !== '' && $priority !== $complaint['priority']) {
            Complaint::update($id, ['priority' => $priority]);
        }
        // L'agent qui fait avancer un dossier non attribué en devient responsable.
        if ($complaint['agent_id'] === null && has_role('agent')) {
            Complaint::update($id, ['agent_id' => auth_id()]);
        }
        if ($status !== $complaint['status']) {
            Complaint::changeStatus($id, $complaint['status'], $status, (int) auth_id(), $this->nullable($note));
            notify(
                (int) $complaint['user_id'],
                'Mise à jour de votre réclamation',
                sprintf('Votre réclamation %s est maintenant « %s ».%s', $complaint['reference'], status_label('complaint', $status), $note !== '' ? ' ' . $note : ''),
                '/citoyen/reclamations/' . $id,
                $status === 'resolved' ? 'success' : ($status === 'rejected' ? 'error' : 'info')
            );
            log_activity('Statut de réclamation modifié', $complaint['reference'] . ' → ' . status_label('complaint', $status));
        }
        flash('success', msg('complaint.status'));
        redirect('/agent/reclamations/' . $id);
    }

    /** « Affecter un service » : réoriente la réclamation vers un autre service municipal. */
    public function assignDepartment(int $id): void
    {
        $complaint = $this->managedComplaint($id);
        $departmentId = (int) $this->input('department_id');
        $department = Department::find($departmentId);
        if ($department === null) {
            $this->backWithErrors(['department_id' => 'Veuillez choisir un service valide.']);
        }
        $changes = ['department_id' => $departmentId];
        // Changer de service libère l'agent (sauf s'il appartient au nouveau service).
        if ($complaint['agent_id'] !== null) {
            $agent = User::find((int) $complaint['agent_id']);
            if ($agent === null || (int) $agent['department_id'] !== $departmentId) {
                $changes['agent_id'] = null;
            }
        }
        Complaint::update($id, $changes);
        Complaint::addHistory($id, (int) auth_id(), $complaint['status'], $complaint['status'], 'Affectée au service : ' . $department['name']);
        Notification::notifyMany(
            User::agentIdsForDepartment($departmentId),
            'Réclamation transférée à votre service',
            $complaint['reference'] . ' — ' . $complaint['title'],
            '/agent/reclamations/' . $id
        );
        log_activity('Réclamation affectée', $complaint['reference'] . ' → ' . $department['name']);
        flash('success', msg('complaint.assigned'));
        redirect(Complaint::agentCanView(array_merge($complaint, $changes), auth_user()) ? '/agent/reclamations/' . $id : '/agent/reclamations');
    }

    public function takeOver(int $id): void
    {
        $complaint = $this->managedComplaint($id);
        $this->denyUnless(has_role('agent'));
        $changes = ['agent_id' => auth_id()];
        if ($complaint['department_id'] === null && auth_user()['department_id']) {
            $changes['department_id'] = auth_user()['department_id'];
        }
        Complaint::update($id, $changes);
        Complaint::addHistory($id, (int) auth_id(), $complaint['status'], $complaint['status'], 'Prise en charge par ' . auth_user()['full_name']);
        flash('success', msg('complaint.taken'));
        redirect('/agent/reclamations/' . $id);
    }

    // =========================================================================
    // Administration
    // =========================================================================

    public function assignAgent(int $id): void
    {
        $complaint = $this->findOr404(Complaint::find($id));
        $agentId = $this->input('agent_id');
        if ($agentId === '') {
            Complaint::update($id, ['agent_id' => null]);
            flash('success', msg('complaint.agent'));
            redirect_back();
        }
        $agent = User::find((int) $agentId);
        if ($agent === null || $agent['role'] !== 'agent') {
            $this->backWithErrors(['agent_id' => 'Agent introuvable.']);
        }
        $changes = ['agent_id' => (int) $agent['id']];
        if ($agent['department_id'] !== null) {
            $changes['department_id'] = (int) $agent['department_id'];
        }
        Complaint::update($id, $changes);
        Complaint::addHistory($id, (int) auth_id(), $complaint['status'], $complaint['status'], 'Agent responsable : ' . $agent['full_name']);
        notify((int) $agent['id'], 'Réclamation qui vous est affectée', $complaint['reference'] . ' — ' . $complaint['title'], '/agent/reclamations/' . $id, 'warning');
        log_activity('Agent affecté', $complaint['reference'] . ' → ' . $agent['full_name']);
        flash('success', msg('complaint.agent'));
        redirect_back();
    }

    public function adminDestroy(int $id): void
    {
        $complaint = $this->findOr404(Complaint::find($id));
        Complaint::delete($id);
        delete_upload($complaint['photo']);
        log_activity('Réclamation supprimée (admin)', $complaint['reference']);
        flash('success', msg('deleted'));
        redirect('/administrateur/reclamations');
    }

    // =========================================================================
    // Utilitaires
    // =========================================================================

    /** Un citoyen n'accède qu'à ses propres réclamations (404 sinon, pour ne rien révéler). */
    private function ownComplaint(int $id): array
    {
        $complaint = Complaint::findDetailed($id);
        if ($complaint === null || (int) $complaint['user_id'] !== auth_id()) {
            abort(404);
        }
        return $complaint;
    }

    private function managedComplaint(int $id): array
    {
        $complaint = $this->findOr404(Complaint::find($id));
        $this->denyUnless(Complaint::agentCanManage($complaint, auth_user()));
        return $complaint;
    }

    /** Une réclamation n'est modifiable par le citoyen que tant qu'elle est en attente. */
    private function ensureEditable(array $complaint): void
    {
        if ($complaint['status'] !== 'pending') {
            flash('error', msg('complaint.locked'));
            redirect('/citoyen/reclamations/' . $complaint['id']);
        }
    }

    /** Brouillon de réclamation à partir d'une analyse IA appartenant au citoyen connecté. */
    private function aiDraft(int $messageId): ?array
    {
        if ($messageId <= 0) {
            return null;
        }
        $row = AiMessage::findAnalysisForUser($messageId, (int) auth_id());
        if ($row === null || Category::find((int) ($row['analysis']['category_id'] ?? 0)) === null) {
            return null;
        }
        $a = $row['analysis'];
        $severities = ['faible' => 'Faible', 'moderee' => 'Modérée', 'elevee' => 'Élevée', 'critique' => 'Critique'];
        return [
            'ai_id'          => (int) $row['id'],
            'category_id'    => (int) $a['category_id'],
            'title'          => (string) ($a['title'] ?? ''),
            'description'    => (string) ($a['description'] ?? ''),
            'priority'       => in_array($a['priority'] ?? '', ['low', 'normal', 'high', 'urgent'], true) ? $a['priority'] : 'normal',
            'severity_label' => $severities[$a['severity'] ?? ''] ?? 'Modérée',
            'photo'          => $row['photo'] && is_file(UPLOAD_PATH . '/' . $row['photo']) ? $row['photo'] : null,
        ];
    }

    private function validated(): array
    {
        $data = $this->only(['title', 'description', 'category_id', 'location', 'latitude', 'longitude']);
        $v = Validator::make($data, [
            'title'       => 'required|min:5|max:150',
            'description' => 'required|min:15|max:3000',
            'category_id' => 'required|integer',
            'location'    => 'required|min:3|max:255',
        ], self::LABELS);
        if ($data['category_id'] !== '' && Category::find((int) $data['category_id']) === null) {
            $v->addError('category_id', 'Veuillez choisir une catégorie valide.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        return [
            'title'       => $data['title'],
            'description' => $data['description'],
            'category_id' => (int) $data['category_id'],
            'location'    => $data['location'],
            'latitude'    => parse_coordinate($data['latitude'], -90, 90),
            'longitude'   => parse_coordinate($data['longitude'], -180, 180),
        ];
    }
}
