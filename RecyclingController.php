<?php
declare(strict_types=1);

/** Module 5B/C/D — Sensibilisation au tri, points de collecte et campagnes de recyclage. */
final class RecyclingController extends Controller
{
    public function index(): void
    {
        $this->render('recycling/index', [
            'title'      => 'Déchets et recyclage',
            'categories' => WasteCategory::ordered(),
            'campaigns'  => RecyclingCampaign::upcoming(3),
            'pointsCount' => count(RecyclingPoint::active()),
        ]);
    }

    public function campaigns(): void
    {
        $this->render('recycling/campaigns', [
            'title'     => 'Campagnes de recyclage',
            'campaigns' => RecyclingCampaign::listing(),
            'joinedIds' => has_role('citizen') ? RecyclingCampaign::joinedIds((int) auth_id()) : [],
        ]);
    }

    public function join(int $id): void
    {
        $campaign = $this->findOr404(RecyclingCampaign::find($id));
        $error = RecyclingCampaign::join($id, (int) auth_id());
        if ($error !== null) {
            flash('error', $error);
        } else {
            notify((int) auth_id(), 'Participation enregistrée', sprintf('%s — %s à %s.', $campaign['title'], format_date($campaign['campaign_date']), format_time($campaign['start_time'])), '/recyclage/campagnes', 'success');
            log_activity('Participation campagne recyclage', $campaign['title']);
            flash('success', msg('recycling.joined'));
        }
        redirect('/recyclage/campagnes');
    }

    public function leave(int $id): void
    {
        $this->findOr404(RecyclingCampaign::find($id));
        RecyclingCampaign::leave($id, (int) auth_id());
        flash('success', msg('recycling.left'));
        redirect('/recyclage/campagnes');
    }

    public function points(): void
    {
        $q = $this->query('q');
        $points = RecyclingPoint::active($q);
        $this->render('recycling/collection-points', [
            'title'  => 'Points de collecte',
            'q'      => $q,
            'points' => $points,
            'useMap' => true,
        ]);
    }

    // =========================================================================
    // Agents : campagnes de recyclage
    // =========================================================================

    public function manage(): void
    {
        $campaigns = RecyclingCampaign::listing();
        $selected = (int) $this->query('participants');
        $this->render('agent/campaigns', [
            'title'        => 'Campagnes de recyclage',
            'campaigns'    => $campaigns,
            'selected'     => $selected ? RecyclingCampaign::findDetailed($selected) : null,
            'participants' => $selected ? RecyclingCampaign::participants($selected) : [],
        ]);
    }

    /** Création, ou modification si un identifiant est transmis (formulaire modal unique). */
    public function storeCampaign(): void
    {
        $id = (int) $this->input('id');
        if ($id > 0) {
            $this->updateCampaign($id);
            return;
        }
        $data = $this->validatedCampaign(true);
        $data['created_by'] = auth_id();
        RecyclingCampaign::create($data);
        log_activity('Campagne de recyclage créée', $data['title']);
        flash('success', msg('recycling.saved'));
        redirect('/agent/campagnes');
    }

    public function updateCampaign(int $id): void
    {
        $campaign = $this->findOr404(RecyclingCampaign::find($id));
        $data = $this->validatedCampaign(false);
        RecyclingCampaign::update($id, $data);
        if ($data['status'] === 'cancelled' && $campaign['status'] !== 'cancelled') {
            $ids = array_map('intval', array_column(RecyclingCampaign::participantIds($id), 'user_id'));
            Notification::notifyMany($ids, 'Campagne annulée', 'La campagne « ' . $campaign['title'] . ' » a été annulée.', '/recyclage/campagnes', 'warning');
        }
        log_activity('Campagne de recyclage modifiée', $data['title']);
        flash('success', msg('recycling.saved'));
        redirect('/agent/campagnes');
    }

    public function destroyCampaign(int $id): void
    {
        $campaign = $this->findOr404(RecyclingCampaign::find($id));
        RecyclingCampaign::delete($id);
        log_activity('Campagne de recyclage supprimée', $campaign['title']);
        flash('success', msg('deleted'));
        redirect('/agent/campagnes');
    }

    // =========================================================================
    // Administration : points de collecte
    // =========================================================================

    public function savePoint(): void
    {
        $id = (int) $this->input('id');
        $data = $this->only(['name', 'address', 'accepted_types', 'opening_hours', 'description', 'latitude', 'longitude']);
        $v = Validator::make($data, [
            'name'           => 'required|min:3|max:150',
            'address'        => 'required|max:255',
            'accepted_types' => 'required|max:255',
            'opening_hours'  => 'required|max:255',
            'description'    => 'max:2000',
            'latitude'       => 'numeric|min_value:-90|max_value:90',
            'longitude'      => 'numeric|min_value:-180|max_value:180',
        ], ['name' => 'Nom', 'address' => 'Adresse', 'accepted_types' => 'Déchets acceptés', 'opening_hours' => 'Horaires', 'latitude' => 'Latitude', 'longitude' => 'Longitude']);
        if ($v->fails()) {
            $this->backWithErrorList($v->errors());
        }
        $record = [
            'name'           => $data['name'],
            'address'        => $data['address'],
            'accepted_types' => $data['accepted_types'],
            'opening_hours'  => $data['opening_hours'],
            'description'    => $this->nullable($data['description']),
            'latitude'       => parse_coordinate($data['latitude'], -90, 90),
            'longitude'      => parse_coordinate($data['longitude'], -180, 180),
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($id) {
            $this->findOr404(RecyclingPoint::find($id));
            RecyclingPoint::update($id, $record);
        } else {
            RecyclingPoint::create($record);
        }
        log_activity($id ? 'Point de collecte modifié' : 'Point de collecte créé', $data['name']);
        flash('success', msg('point.saved'));
        redirect('/administrateur/recyclage');
    }

    public function destroyPoint(int $id): void
    {
        $point = $this->findOr404(RecyclingPoint::find($id));
        RecyclingPoint::delete($id);
        log_activity('Point de collecte supprimé', $point['name']);
        flash('success', msg('deleted'));
        redirect('/administrateur/recyclage');
    }

    private function validatedCampaign(bool $isNew): array
    {
        $data = $this->only(['title', 'description', 'campaign_date', 'start_time', 'end_time', 'location', 'max_participants', 'status']);
        $v = Validator::make($data, [
            'title'            => 'required|min:5|max:150',
            'description'      => 'required|min:15|max:3000',
            'campaign_date'    => 'required|date' . ($isNew ? '|after_or_equal:today' : ''),
            'start_time'       => 'required|time',
            'end_time'         => 'time',
            'location'         => 'required|max:255',
            'max_participants' => 'integer|min_value:1|max_value:100000',
            'status'           => 'required|in:' . implode(',', array_keys(status_map('recycling'))),
        ], [
            'title' => 'Titre', 'description' => 'Description', 'campaign_date' => 'Date', 'start_time' => 'Heure de début',
            'end_time' => 'Heure de fin', 'location' => 'Lieu', 'max_participants' => 'Nombre maximal de participants', 'status' => 'Statut',
        ]);
        if ($data['end_time'] !== '' && $data['start_time'] !== '' && $data['end_time'] <= $data['start_time']) {
            $v->addError('end_time', "L'heure de fin doit être postérieure à l'heure de début.");
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        return [
            'title'            => $data['title'],
            'description'      => $data['description'],
            'campaign_date'    => $data['campaign_date'],
            'start_time'       => $data['start_time'],
            'end_time'         => $this->nullable($data['end_time']),
            'location'         => $data['location'],
            'max_participants' => $data['max_participants'] !== '' ? (int) $data['max_participants'] : null,
            'status'           => $data['status'],
        ];
    }
}
