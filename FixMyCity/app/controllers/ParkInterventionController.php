<?php
declare(strict_types=1);

/** Module 2 — Parcs, jardins, interventions et équipes. */
final class ParkInterventionController extends Controller
{
    // =========================================================================
    // Citoyen / public
    // =========================================================================

    public function index(): void
    {
        $this->render('park/index', [
            'title'     => 'Parcs et jardins',
            'myReports' => has_role('citizen') ? ParkIntervention::forUser((int) auth_id()) : [],
            'stats'     => ParkIntervention::countByStatus(),
        ]);
    }

    public function create(): void
    {
        $this->render('park/report', ['title' => 'Signaler un problème dans un parc', 'useMap' => true]);
    }

    public function store(): void
    {
        $data = $this->only(['issue_type', 'title', 'description', 'park_name', 'location', 'latitude', 'longitude']);
        $v = Validator::make($data, [
            'issue_type'  => 'required|in:' . implode(',', array_keys(type_options('park_issue'))),
            'title'       => 'required|min:5|max:150',
            'description' => 'required|min:15|max:3000',
            'park_name'   => 'required|min:3|max:150',
            'location'    => 'required|min:3|max:255',
        ], [
            'issue_type' => 'Type de problème', 'title' => 'Titre', 'description' => 'Description',
            'park_name'  => 'Parc ou jardin', 'location' => 'Emplacement précis',
        ]);
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        [$photo, $error] = upload_image($_FILES['photo'] ?? null, 'interventions');
        if ($error) {
            $this->backWithErrors(['photo' => $error], $_POST);
        }

        $result = ParkIntervention::submit([
            'issue_type'  => $data['issue_type'],
            'title'       => $data['title'],
            'description' => $data['description'],
            'park_name'   => $data['park_name'],
            'location'    => $data['location'],
            'latitude'    => parse_coordinate($data['latitude'], -90, 90),
            'longitude'   => parse_coordinate($data['longitude'], -180, 180),
            'photo'       => $photo,
        ], (int) auth_id());

        Notification::notifyMany(
            User::agentIdsForDepartment($this->greenDepartmentId()),
            'Nouveau signalement dans un parc',
            $result['reference'] . ' — ' . $data['title'] . ' (' . $data['park_name'] . ')',
            '/parcs/signalements/' . $result['id']
        );
        log_activity('Signalement parc créé', $result['reference']);
        flash('success', msg('park.created', ['ref' => $result['reference']]));
        redirect('/parcs/signalements/' . $result['id']);
    }

    /** Détail : visible par l'auteur, les agents et les administrateurs. */
    public function show(int $id): void
    {
        $intervention = $this->findOr404(ParkIntervention::findDetailed($id));
        $user = auth_user();
        $isOwner = (int) $intervention['user_id'] === (int) $user['id'];
        if (!$isOwner && !has_role('agent', 'admin')) {
            abort(404);
        }
        $this->render('park/details', [
            'title'        => $intervention['reference'],
            'intervention' => $intervention,
            'updates'      => ParkIntervention::updates($id),
            'canManage'    => has_role('agent', 'admin') && ParkIntervention::agentCanManage($intervention, $user),
            'teams'        => InterventionTeam::active(),
            'useMap'       => $intervention['latitude'] !== null,
        ]);
    }

    // =========================================================================
    // Agent / administrateur
    // =========================================================================

    public function manage(): void
    {
        $filters = [
            'status'     => $this->query('status'),
            'issue_type' => $this->query('issue_type'),
            'team'       => $this->query('team'),
            'q'          => $this->query('q'),
        ];
        $this->render('park/interventions', [
            'title'      => 'Parcs et jardins — signalements',
            'filters'    => $filters,
            'pagination' => ParkIntervention::paginateAll($filters, $this->page()),
            'teams'      => InterventionTeam::active(),
            'stats'      => ParkIntervention::countByStatus(),
        ]);
    }

    /** Agenda des interventions programmées + réclamations actives de l'agent. */
    public function agenda(): void
    {
        $agentId = has_role('admin') ? null : (int) auth_id();
        $this->render('agent/interventions', [
            'title'      => 'Interventions planifiées',
            'agenda'     => ParkIntervention::agenda($agentId),
            'complaints' => $agentId ? Complaint::activeForAgent($agentId) : [],
        ]);
    }

    /** Mise à jour : statut, équipe, date, compte rendu, photo après intervention. */
    public function updateIntervention(int $id): void
    {
        $intervention = $this->findOr404(ParkIntervention::find($id));
        $this->denyUnless(ParkIntervention::agentCanManage($intervention, auth_user()));

        $data = $this->only(['status', 'team_id', 'scheduled_date', 'report', 'note']);
        $v = Validator::make($data, [
            'status'         => 'required|in:' . implode(',', array_keys(status_map('park'))),
            'team_id'        => 'integer',
            'scheduled_date' => 'date',
            'report'         => 'max:3000',
            'note'           => 'max:1000',
        ], ['status' => 'Statut', 'team_id' => 'Équipe', 'scheduled_date' => "Date d'intervention", 'report' => 'Compte rendu', 'note' => 'Commentaire']);
        if ($data['status'] === 'scheduled' && $data['scheduled_date'] === '') {
            $v->addError('scheduled_date', "Veuillez indiquer la date d'intervention.");
        }
        if ($data['status'] === 'scheduled' && $data['team_id'] === '') {
            $v->addError('team_id', 'Veuillez affecter une équipe.');
        }
        if ($data['status'] === 'completed' && $data['report'] === '') {
            $v->addError('report', 'Le compte rendu est obligatoire pour clôturer une intervention.');
        }
        if ($data['team_id'] !== '' && InterventionTeam::find((int) $data['team_id']) === null) {
            $v->addError('team_id', 'Équipe introuvable.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }

        [$afterPhoto, $error] = upload_image($_FILES['after_photo'] ?? null, 'interventions');
        if ($error) {
            $this->backWithErrors(['after_photo' => $error], $_POST);
        }

        $changes = [
            'status'         => $data['status'],
            'team_id'        => $data['team_id'] !== '' ? (int) $data['team_id'] : null,
            'scheduled_date' => $this->nullable($data['scheduled_date']),
            'report'         => $this->nullable($data['report']),
            'completed_at'   => $data['status'] === 'completed' ? ($intervention['completed_at'] ?? date('Y-m-d H:i:s')) : null,
        ];
        if ($intervention['agent_id'] === null && has_role('agent')) {
            $changes['agent_id'] = auth_id();
        }
        if ($afterPhoto !== null) {
            delete_upload($intervention['after_photo']);
            $changes['after_photo'] = $afterPhoto;
        }

        ParkIntervention::transaction(static function () use ($id, $changes, $data, $afterPhoto) {
            ParkIntervention::update($id, $changes);
            ParkIntervention::addUpdate($id, auth_id(), $data['status'], $data['note'] !== '' ? $data['note'] : null, $afterPhoto);
        });

        if ($data['status'] !== $intervention['status']) {
            notify(
                (int) $intervention['user_id'],
                'Suivi de votre signalement',
                sprintf('Votre signalement %s est maintenant « %s ».', $intervention['reference'], status_label('park', $data['status'])),
                '/parcs/signalements/' . $id,
                $data['status'] === 'completed' ? 'success' : 'info'
            );
        }
        log_activity('Intervention parc mise à jour', $intervention['reference'] . ' → ' . status_label('park', $data['status']));
        flash('success', msg('park.updated'));
        redirect('/parcs/signalements/' . $id);
    }

    // =========================================================================
    // Équipes (administrateur)
    // =========================================================================

    public function teams(): void
    {
        $teams = InterventionTeam::allWithStats();
        foreach ($teams as &$team) {
            $team['recent'] = InterventionTeam::interventions((int) $team['id'], 4);
        }
        unset($team);
        $this->render('admin/teams', [
            'title'  => "Équipes d'intervention",
            'teams'  => $teams,
            'agents' => User::agents(),
        ]);
    }

    public function saveTeam(): void
    {
        $id = (int) $this->input('id');
        $data = $this->only(['name', 'specialty', 'leader_id', 'members_count', 'phone', 'description']);
        $v = Validator::make($data, [
            'name'          => 'required|min:3|max:120',
            'specialty'     => 'required|max:120',
            'leader_id'     => 'integer',
            'members_count' => 'required|integer|min_value:1|max_value:200',
            'phone'         => 'phone',
            'description'   => 'max:1000',
        ], ['name' => "Nom de l'équipe", 'specialty' => 'Spécialité', 'leader_id' => 'Responsable', 'members_count' => 'Nombre de membres', 'phone' => 'Téléphone']);
        if (!$v->fails() && InterventionTeam::nameExists($data['name'], $id ?: null)) {
            $v->addError('name', 'Une équipe porte déjà ce nom.');
        }
        if ($data['leader_id'] !== '') {
            $leader = User::find((int) $data['leader_id']);
            if ($leader === null || $leader['role'] !== 'agent') {
                $v->addError('leader_id', 'Le responsable doit être un agent municipal.');
            }
        }
        if ($v->fails()) {
            $this->backWithErrorList($v->errors());
        }
        $record = [
            'name'          => $data['name'],
            'specialty'     => $data['specialty'],
            'leader_id'     => $data['leader_id'] !== '' ? (int) $data['leader_id'] : null,
            'members_count' => (int) $data['members_count'],
            'phone'         => $this->nullable($data['phone']),
            'description'   => $this->nullable($data['description']),
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($id) {
            $this->findOr404(InterventionTeam::find($id));
            InterventionTeam::update($id, $record);
        } else {
            InterventionTeam::create($record);
        }
        log_activity($id ? 'Équipe modifiée' : 'Équipe créée', $data['name']);
        flash('success', msg('team.saved'));
        redirect('/administrateur/equipes');
    }

    public function destroyTeam(int $id): void
    {
        $team = $this->findOr404(InterventionTeam::find($id));
        InterventionTeam::delete($id);
        log_activity('Équipe supprimée', $team['name']);
        flash('success', msg('team.deleted'));
        redirect('/administrateur/equipes');
    }

    private function greenDepartmentId(): ?int
    {
        foreach (Department::options() as $department) {
            if (stripos($department['name'], 'vert') !== false) {
                return (int) $department['id'];
            }
        }
        return null;
    }
}
