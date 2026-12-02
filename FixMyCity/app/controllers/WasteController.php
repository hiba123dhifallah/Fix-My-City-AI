<?php
declare(strict_types=1);

/** Module 5A — Signalement et traitement des déchets. */
final class WasteController extends Controller
{
    public function create(): void
    {
        $this->render('recycling/report-waste', [
            'title'      => 'Signaler des déchets',
            'categories' => WasteCategory::ordered(),
            'myReports'  => WasteReport::forUser((int) auth_id()),
            'useMap'     => true,
        ]);
    }

    public function store(): void
    {
        $data = $this->only(['report_type', 'waste_category_id', 'description', 'location', 'latitude', 'longitude']);
        $v = Validator::make($data, [
            'report_type'       => 'required|in:' . implode(',', array_keys(type_options('waste_report'))),
            'waste_category_id' => 'integer',
            'description'       => 'required|min:10|max:3000',
            'location'          => 'required|min:3|max:255',
        ], ['report_type' => 'Type de signalement', 'waste_category_id' => 'Type de déchets', 'description' => 'Description', 'location' => 'Emplacement']);
        if ($data['waste_category_id'] !== '' && WasteCategory::find((int) $data['waste_category_id']) === null) {
            $v->addError('waste_category_id', 'Catégorie introuvable.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        [$photo, $error] = upload_image($_FILES['photo'] ?? null, 'waste');
        if ($error) {
            $this->backWithErrors(['photo' => $error], $_POST);
        }

        $reference = WasteReport::submit([
            'report_type'       => $data['report_type'],
            'waste_category_id' => $data['waste_category_id'] !== '' ? (int) $data['waste_category_id'] : null,
            'description'       => $data['description'],
            'location'          => $data['location'],
            'latitude'          => parse_coordinate($data['latitude'], -90, 90),
            'longitude'         => parse_coordinate($data['longitude'], -180, 180),
            'photo'             => $photo,
        ], (int) auth_id());

        $cleanliness = null;
        foreach (Department::options() as $department) {
            if (stripos($department['name'], 'propreté') !== false) {
                $cleanliness = (int) $department['id'];
            }
        }
        Notification::notifyMany(User::agentIdsForDepartment($cleanliness), 'Nouveau signalement de déchets', $reference . ' — ' . type_label('waste_report', $data['report_type']) . ' : ' . $data['location'], '/agent/dechets?q=' . $reference);
        log_activity('Signalement déchets', $reference);
        flash('success', msg('waste.created', ['ref' => $reference]));
        redirect('/recyclage/signaler#mes-signalements');
    }

    public function manage(): void
    {
        $filters = ['status' => $this->query('status'), 'type' => $this->query('type'), 'q' => $this->query('q')];
        $pagination = WasteReport::paginateAll($filters, $this->page());
        foreach ($pagination['items'] as &$report) {
            $report['can_manage'] = WasteReport::agentCanManage($report, auth_user());
        }
        unset($report);
        $this->render('agent/waste', [
            'title'      => 'Gestion des déchets',
            'filters'    => $filters,
            'pagination' => $pagination,
            'stats'      => WasteReport::countByStatus(),
        ]);
    }

    public function updateReport(int $id): void
    {
        $report = $this->findOr404(WasteReport::find($id));
        $this->denyUnless(WasteReport::agentCanManage($report, auth_user()));
        $status = $this->input('status');
        $note = $this->input('agent_note');
        $v = Validator::make(['status' => $status, 'agent_note' => $note], [
            'status'     => 'required|in:' . implode(',', array_keys(status_map('waste'))),
            'agent_note' => 'max:2000',
        ], ['status' => 'Statut', 'agent_note' => 'Commentaire']);
        if (in_array($status, ['resolved', 'rejected'], true) && $note === '') {
            $v->addError('agent_note', 'Un commentaire est requis pour clôturer le signalement.');
        }
        if ($v->fails()) {
            flash('error', implode(' ', $v->errors()));
            redirect_back();
        }
        $changes = ['status' => $status, 'agent_note' => $this->nullable($note)];
        if ($report['agent_id'] === null && has_role('agent')) {
            $changes['agent_id'] = auth_id();
        }
        WasteReport::update($id, $changes);
        if ($status !== $report['status']) {
            notify((int) $report['user_id'], 'Suivi de votre signalement', sprintf('Votre signalement %s est maintenant « %s ».', $report['reference'], status_label('waste', $status)), '/recyclage/signaler#mes-signalements', $status === 'resolved' ? 'success' : 'info');
        }
        log_activity('Signalement déchets mis à jour', $report['reference'] . ' → ' . status_label('waste', $status));
        flash('success', msg('waste.updated'));
        redirect_back('/agent/dechets');
    }
}
