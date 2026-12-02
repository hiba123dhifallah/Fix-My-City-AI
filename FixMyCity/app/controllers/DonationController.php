<?php
declare(strict_types=1);

/**
 * Module 4 — Campagnes de dons.
 * Version 1 : les contributions sont des promesses de dons (aucun paiement en ligne,
 * aucune donnée bancaire collectée).
 */
final class DonationController extends Controller
{
    private const MAX_DONATION = 100000;

    public function index(): void
    {
        $filters = ['q' => $this->query('q'), 'state' => $this->query('state', 'active')];
        $this->render('donations/index', [
            'title'         => 'Campagnes de dons',
            'filters'       => $filters,
            'pagination'    => DonationCampaign::paginatePublic($filters, $this->page()),
            'myDonations'   => has_role('citizen') ? Donation::forUser((int) auth_id()) : [],
            'myAssociation' => has_role('citizen') ? Association::findByUser((int) auth_id()) : null,
        ]);
    }

    public function show(int $id): void
    {
        $campaign = $this->findOr404(DonationCampaign::findDetailed($id));
        $isManager = (int) $campaign['manager_id'] === auth_id();
        $public = $campaign['association_status'] === 'approved' && in_array($campaign['status'], ['active', 'completed'], true);
        if (!$public && !$isManager && !has_role('admin')) {
            abort(404);
        }
        $this->render('donations/details', [
            'title'     => $campaign['title'],
            'campaign'  => $campaign,
            'updates'   => DonationCampaign::updates($id),
            'donations' => Donation::forCampaign($id, 10),
            'isOpen'    => DonationCampaign::isOpen($campaign),
            'isManager' => $isManager,
        ]);
    }

    public function create(): void
    {
        $association = $this->approvedAssociation();
        $this->render('donations/create-campaign', ['title' => 'Nouvelle campagne de dons', 'campaign' => null, 'association' => $association]);
    }

    public function store(): void
    {
        $association = $this->approvedAssociation();
        $data = $this->validated(null);
        [$image, $error] = upload_image($_FILES['image'] ?? null, 'campaigns');
        if ($error) {
            $this->backWithErrors(['image' => $error], $_POST);
        }
        $data['image'] = $image;
        $data['association_id'] = $association['id'];
        $id = DonationCampaign::create($data);
        log_activity('Campagne de dons créée', $data['title']);
        flash('success', msg('campaign.saved'));
        redirect('/donations/' . $id);
    }

    public function edit(int $id): void
    {
        $campaign = $this->ownCampaign($id);
        $this->render('donations/create-campaign', [
            'title'       => 'Modifier la campagne',
            'campaign'    => $campaign,
            'association' => $this->approvedAssociation(),
        ]);
    }

    public function update(int $id): void
    {
        $campaign = $this->ownCampaign($id);
        $data = $this->validated($campaign);
        [$image, $error] = upload_image($_FILES['image'] ?? null, 'campaigns');
        if ($error) {
            $this->backWithErrors(['image' => $error], $_POST);
        }
        if ($image !== null) {
            delete_upload($campaign['image']);
            $data['image'] = $image;
        }
        DonationCampaign::update($id, $data);
        flash('success', msg('campaign.saved'));
        redirect('/donations/' . $id);
    }

    /** Promesse de don d'un citoyen. */
    public function donate(int $id): void
    {
        $campaign = $this->findOr404(DonationCampaign::findDetailed($id));
        if (!DonationCampaign::isOpen($campaign)) {
            flash('error', msg('campaign.closed'));
            redirect('/donations/' . $id);
        }
        $amountRaw = $this->input('amount');
        $message = $this->input('message');
        $v = Validator::make(['amount' => $amountRaw, 'message' => $message], [
            'amount'  => 'required|numeric|min_value:10|max_value:' . self::MAX_DONATION,
            'message' => 'max:255',
        ], ['amount' => 'Montant', 'message' => 'Message']);
        if (!isset($_POST['pledge_terms'])) {
            $v->addError('pledge_terms', 'Veuillez confirmer votre engagement.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        $amount = round((float) parse_decimal($amountRaw), 2);
        Donation::pledge($id, (int) auth_id(), $amount, $this->nullable($message), isset($_POST['is_anonymous']));

        notify((int) $campaign['manager_id'], 'Nouvelle promesse de don', sprintf('%s pour « %s ».', format_money($amount), $campaign['title']), '/associations/mon-espace#contributions', 'success');
        log_activity('Promesse de don', $campaign['title'] . ' — ' . format_money($amount));
        flash('success', msg('donation.created', ['amount' => format_money($amount)]));
        redirect('/donations/' . $id);
    }

    public function storeUpdate(int $id): void
    {
        $campaign = $this->ownCampaign($id);
        $data = $this->only(['update_title', 'update_message']);
        $v = Validator::make($data, [
            'update_title'   => 'required|min:3|max:150',
            'update_message' => 'required|min:10|max:3000',
        ], ['update_title' => 'Titre', 'update_message' => 'Message']);
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        DonationCampaign::addUpdate($id, $data['update_title'], $data['update_message']);
        flash('success', msg('campaign.update_added'));
        redirect('/donations/' . $id . '#actualites');
    }

    /** Le responsable de l'association confirme la réception d'un don ou l'annule. */
    public function updateDonationStatus(int $id): void
    {
        $donation = $this->findOr404(Donation::findWithManager($id));
        $this->denyUnless((int) $donation['manager_id'] === auth_id());
        $status = $this->input('status');
        if (!in_array($status, ['pledged', 'confirmed', 'cancelled'], true)) {
            flash('error', msg('form.invalid'));
            redirect_back();
        }
        Donation::setStatus($id, $status);
        flash('success', msg('donation.status'));
        redirect('/associations/mon-espace#contributions');
    }

    // =========================================================================
    // Administration
    // =========================================================================

    public function adminIndex(): void
    {
        $filters = ['status' => $this->query('status'), 'q' => $this->query('q')];
        $this->render('admin/donations', [
            'title'      => 'Campagnes de dons',
            'filters'    => $filters,
            'pagination' => DonationCampaign::paginateAdmin($filters, $this->page()),
            'totals'     => DonationCampaign::totals(),
        ]);
    }

    public function updateCampaignStatus(int $id): void
    {
        $campaign = $this->findOr404(DonationCampaign::findDetailed($id));
        $status = $this->input('status');
        if (!array_key_exists($status, status_map('campaign'))) {
            flash('error', msg('form.invalid'));
            redirect_back();
        }
        DonationCampaign::update($id, ['status' => $status]);
        notify((int) $campaign['manager_id'], 'Statut de votre campagne', sprintf('La campagne « %s » est maintenant « %s ».', $campaign['title'], status_label('campaign', $status)), '/donations/' . $id);
        log_activity('Campagne : ' . status_label('campaign', $status), $campaign['title']);
        flash('success', msg('saved'));
        redirect_back('/administrateur/donations');
    }

    // =========================================================================

    private function approvedAssociation(): array
    {
        $association = Association::findByUser((int) auth_id());
        if ($association === null) {
            flash('info', "Inscrivez d'abord votre association.");
            redirect('/associations/inscription');
        }
        if ($association['status'] !== 'approved') {
            flash('error', msg('association.not_approved'));
            redirect('/associations/mon-espace');
        }
        return $association;
    }

    private function ownCampaign(int $id): array
    {
        $campaign = $this->findOr404(DonationCampaign::findDetailed($id));
        $this->denyUnless((int) $campaign['manager_id'] === auth_id());
        return $campaign;
    }

    private function validated(?array $campaign): array
    {
        $data = $this->only(['title', 'description', 'goal_amount', 'start_date', 'end_date', 'status']);
        $v = Validator::make($data, [
            'title'       => 'required|min:5|max:150',
            'description' => 'required|min:30|max:5000',
            'goal_amount' => 'required|numeric|min_value:100|max_value:10000000',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'status'      => 'required|in:draft,active,completed',
        ], ['title' => 'Titre', 'description' => 'Description', 'goal_amount' => 'Objectif de collecte', 'start_date' => 'Date de début', 'end_date' => 'Date de fin', 'status' => 'Statut']);
        if ($campaign === null && $data['end_date'] !== '' && $data['end_date'] < date('Y-m-d')) {
            $v->addError('end_date', 'La date de fin doit être dans le futur.');
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        return [
            'title'       => $data['title'],
            'description' => $data['description'],
            'goal_amount' => round((float) parse_decimal($data['goal_amount']), 2),
            'start_date'  => $data['start_date'],
            'end_date'    => $data['end_date'],
            'status'      => $data['status'],
        ];
    }
}
