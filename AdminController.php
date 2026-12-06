<?php
declare(strict_types=1);

/** Administration : réclamations, catégories, recyclage, rapports et paramètres. */
final class AdminController extends Controller
{
    public function complaints(): void
    {
        $filters = [
            'status'     => $this->query('status'),
            'category'   => $this->query('category'),
            'department' => $this->query('department'),
            'agent'      => $this->query('agent'),
            'q'          => $this->query('q'),
        ];
        $this->render('admin/complaints', [
            'title'       => 'Réclamations',
            'filters'     => $filters,
            'pagination'  => Complaint::paginateAll($filters, $this->page()),
            'categories'  => Category::options(),
            'departments' => Department::options(),
            'agents'      => User::agents(),
            'counts'      => Complaint::countByStatus(),
        ]);
    }

    // =========================================================================
    // Catégories, services et catégories de déchets
    // =========================================================================

    public function categories(): void
    {
        $this->render('admin/categories', [
            'title'           => 'Catégories et services',
            'categories'      => Category::allWithStats(),
            'departments'     => Department::allWithStats(),
            'wasteCategories' => WasteCategory::ordered(),
        ]);
    }

    public function saveCategory(): void
    {
        $id = (int) $this->input('id');
        $data = $this->only(['name', 'description', 'icon', 'color', 'department_id']);
        $v = Validator::make($data, [
            'name'          => 'required|min:3|max:100',
            'description'   => 'max:255',
            'icon'          => 'required|max:40',
            'department_id' => 'integer',
        ], ['name' => 'Nom', 'description' => 'Description', 'icon' => 'Icône', 'department_id' => 'Service']);
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $data['color'])) {
            $v->addError('color', 'Couleur invalide.');
        }
        if (!$v->fails() && Category::nameExists($data['name'], $id ?: null)) {
            $v->addError('name', 'Cette catégorie existe déjà.');
        }
        if ($v->fails()) {
            $this->backWithErrorList($v->errors());
        }
        $record = [
            'name'          => $data['name'],
            'description'   => $this->nullable($data['description']),
            'icon'          => preg_replace('/[^a-z\-]/', '', $data['icon']) ?: 'flag',
            'color'         => strtoupper($data['color']),
            'department_id' => $data['department_id'] !== '' ? (int) $data['department_id'] : null,
        ];
        $id ? Category::update($id, $record) : Category::create($record);
        log_activity($id ? 'Catégorie modifiée' : 'Catégorie créée', $data['name']);
        flash('success', msg('saved'));
        redirect('/administrateur/categories');
    }

    public function deleteCategory(int $id): void
    {
        $this->safeDelete(Category::class, $id, 'Catégorie supprimée');
    }

    public function saveDepartment(): void
    {
        $id = (int) $this->input('id');
        $data = $this->only(['name', 'description', 'email', 'phone']);
        $v = Validator::make($data, [
            'name'        => 'required|min:3|max:120',
            'description' => 'max:1000',
            'email'       => 'email|max:150',
            'phone'       => 'phone',
        ], ['name' => 'Nom du service', 'description' => 'Description', 'email' => 'E-mail', 'phone' => 'Téléphone']);
        if (!$v->fails() && Department::nameExists($data['name'], $id ?: null)) {
            $v->addError('name', 'Ce service existe déjà.');
        }
        if ($v->fails()) {
            $this->backWithErrorList($v->errors());
        }
        $record = array_map(fn ($value) => $this->nullable($value), $data);
        $id ? Department::update($id, $record) : Department::create($record);
        log_activity($id ? 'Service modifié' : 'Service créé', $data['name']);
        flash('success', msg('saved'));
        redirect('/administrateur/categories#services');
    }

    public function deleteDepartment(int $id): void
    {
        $this->safeDelete(Department::class, $id, 'Service supprimé', '#services');
    }

    public function saveWasteCategory(): void
    {
        $id = (int) $this->input('id');
        $data = $this->only(['name', 'description', 'items', 'instructions', 'bin_label', 'color', 'icon', 'sort_order']);
        $v = Validator::make($data, [
            'name'         => 'required|min:3|max:100',
            'description'  => 'required|max:2000',
            'items'        => 'required|max:2000',
            'instructions' => 'required|max:2000',
            'bin_label'    => 'required|max:80',
            'sort_order'   => 'integer',
        ], ['name' => 'Nom', 'description' => 'Description', 'items' => 'Déchets concernés', 'instructions' => 'Consignes de tri', 'bin_label' => 'Bac / conteneur']);
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $data['color'])) {
            $v->addError('color', 'Couleur invalide.');
        }
        if (!$v->fails() && WasteCategory::nameExists($data['name'], $id ?: null)) {
            $v->addError('name', 'Cette catégorie existe déjà.');
        }
        if ($v->fails()) {
            $this->backWithErrorList($v->errors());
        }
        $data['icon'] = preg_replace('/[^a-z\-]/', '', $data['icon']) ?: 'recycle';
        $data['sort_order'] = (int) $data['sort_order'];
        $data['is_recyclable'] = isset($_POST['is_recyclable']) ? 1 : 0;
        $id ? WasteCategory::update($id, $data) : WasteCategory::create($data);
        log_activity($id ? 'Catégorie de tri modifiée' : 'Catégorie de tri créée', $data['name']);
        flash('success', msg('saved'));
        redirect('/administrateur/categories#tri');
    }

    public function deleteWasteCategory(int $id): void
    {
        $this->safeDelete(WasteCategory::class, $id, 'Catégorie de tri supprimée', '#tri');
    }

    // =========================================================================
    // Recyclage
    // =========================================================================

    public function recycling(): void
    {
        $this->render('admin/recycling', [
            'title'     => 'Recyclage',
            'points'    => RecyclingPoint::all('is_active DESC, name ASC'),
            'campaigns' => RecyclingCampaign::listing(),
        ]);
    }

    // =========================================================================
    // Rapports, export et paramètres
    // =========================================================================

    public function reports(): void
    {
        $q = $this->query('q');
        $this->render('admin/reports', [
            'title'          => 'Rapports et statistiques',
            'complaintStats' => Complaint::countByStatus(),
            'byCategory'     => Complaint::countByCategory(),
            'monthly'        => Complaint::monthlyCounts(12),
            'avgResolution'  => Complaint::averageResolutionDays(),
            'parkStats'      => ParkIntervention::countByStatus(),
            'wasteStats'     => WasteReport::countByStatus(),
            'usersByRole'    => User::countByRole(),
            'donations'      => DonationCampaign::totals(),
            'associations'   => Association::countByStatus(),
            'eventsCount'    => Event::countOrganized(),
            'logs'           => ActivityLog::paginateLatest($this->page(), $q),
            'q'              => $q,
        ]);
    }

    /** Export CSV des réclamations (séparateur « ; » pour Excel en français). */
    public function export(): void
    {
        $rows = Complaint::exportRows();
        log_activity('Export CSV', count($rows) . ' réclamations');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reclamations-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
        fputcsv($out, ['Référence', 'Date', 'Titre', 'Catégorie', 'Service', 'Citoyen', 'Agent', 'Localisation', 'Priorité', 'Statut', 'Résolue le'], ';');
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['reference'], $r['created_at'], $r['title'], $r['category_name'], $r['department_name'] ?? '',
                $r['citizen_name'], $r['agent_name'] ?? '', $r['location'], status_label('priority', $r['priority']),
                status_label('complaint', $r['status']), $r['resolved_at'] ?? '',
            ], ';');
        }
        fclose($out);
        exit;
    }

    public function settings(): void
    {
        $this->render('admin/settings', [
            'title'    => 'Paramètres',
            'values'   => Setting::allValues(),
            'keys'     => Setting::KEYS,
        ]);
    }

    public function saveSettings(): void
    {
        $values = [];
        $errors = [];
        foreach (array_keys(Setting::KEYS) as $key) {
            $value = $this->input($key);
            if (mb_strlen($value) > 1000) {
                $errors[$key] = 'Valeur trop longue (1000 caractères maximum).';
            }
            if ($key === 'contact_email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$key] = "L'adresse e-mail n'est pas valide.";
            }
            if (substr($key, -4) === '_url' && $value !== '' && $value !== '#' && !filter_var($value, FILTER_VALIDATE_URL)) {
                $errors[$key] = 'Le lien doit être une URL valide (https://...).';
            }
            $values[$key] = $value;
        }
        if ($errors) {
            $this->backWithErrors($errors, $_POST);
        }
        Setting::saveMany($values);
        log_activity('Paramètres modifiés');
        flash('success', msg('settings.saved'));
        redirect('/administrateur/parametres');
    }

    /** Suppression avec gestion des contraintes d'intégrité (élément encore utilisé). */
    private function safeDelete(string $model, int $id, string $logAction, string $anchor = ''): void
    {
        $record = $this->findOr404($model::find($id));
        try {
            $model::delete($id);
        } catch (PDOException $e) {
            flash('error', msg('delete.in_use'));
            redirect('/administrateur/categories' . $anchor);
        }
        log_activity($logAction, (string) ($record['name'] ?? $id));
        flash('success', msg('deleted'));
        redirect('/administrateur/categories' . $anchor);
    }
}
