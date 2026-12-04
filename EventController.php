<?php
declare(strict_types=1);

/** Module 3 — Événements (consultation publique et gestion administrateur). */
final class EventController extends Controller
{
    public function index(): void
    {
        $filters = [
            'q'        => $this->query('q'),
            'category' => $this->query('category'),
            'when'     => $this->query('when', 'upcoming'),
        ];
        $this->render('events/index', [
            'title'      => 'Événements',
            'filters'    => $filters,
            'pagination' => Event::paginatePublic($filters, $this->page()),
        ]);
    }

    public function show(int $id): void
    {
        $event = $this->findOr404(Event::findDetailed($id));
        if (!in_array($event['status'], ['published', 'completed', 'cancelled'], true) && !has_role('admin')) {
            abort(404);
        }
        $this->render('events/details', [
            'title'       => $event['title'],
            'event'       => $event,
            'reservation' => has_role('citizen') ? Reservation::findForUserEvent((int) auth_id(), $id) : null,
            'isPast'      => Event::isPast($event),
        ]);
    }

    // =========================================================================
    // Administration
    // =========================================================================

    public function adminIndex(): void
    {
        $filters = ['status' => $this->query('status'), 'q' => $this->query('q')];
        $this->render('admin/events', [
            'title'      => 'Événements',
            'filters'    => $filters,
            'pagination' => Event::paginateAdmin($filters, $this->page()),
        ]);
    }

    public function create(): void
    {
        $this->render('admin/event-form', [
            'title'        => 'Nouvel événement',
            'event'        => null,
            'associations' => Association::approvedOptions(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validated(null);
        [$image, $error] = upload_image($_FILES['image'] ?? null, 'events');
        if ($error) {
            $this->backWithErrors(['image' => $error], $_POST);
        }
        $data['image'] = $image;
        $data['available_seats'] = $data['capacity'];
        $data['created_by'] = auth_id();
        Event::create($data);
        log_activity('Événement créé', $data['title']);
        flash('success', msg('event.saved'));
        redirect('/administrateur/evenements');
    }

    public function edit(int $id): void
    {
        $this->render('admin/event-form', [
            'title'        => "Modifier l'événement",
            'event'        => $this->findOr404(Event::find($id)),
            'associations' => Association::approvedOptions(),
            'reserved'     => Event::reservedSeats($id),
        ]);
    }

    public function update(int $id): void
    {
        $event = $this->findOr404(Event::find($id));
        $data = $this->validated($event);
        [$image, $error] = upload_image($_FILES['image'] ?? null, 'events');
        if ($error) {
            $this->backWithErrors(['image' => $error], $_POST);
        }
        if ($image !== null) {
            delete_upload($event['image']);
            $data['image'] = $image;
        }

        $cancelled = $data['status'] === 'cancelled' && $event['status'] !== 'cancelled';
        try {
            Event::transaction(static function (PDO $pdo) use ($id, $data) {
                $pdo->prepare('SELECT id FROM events WHERE id = ? FOR UPDATE')->execute([$id]);
                $reserved = Event::reservedSeats($id);
                if ($data['capacity'] < $reserved) {
                    throw new DomainException("La capacité ne peut pas être inférieure au nombre de places déjà réservées ($reserved).");
                }
                $data['available_seats'] = $data['capacity'] - $reserved;
                Event::update($id, $data);
            });
        } catch (DomainException $e) {
            if (isset($data['image'])) {
                delete_upload($data['image']);
            }
            $this->backWithErrors(['capacity' => $e->getMessage()], $_POST);
        }

        if ($cancelled) {
            Notification::notifyMany(
                Reservation::activeUserIds($id),
                'Événement annulé',
                'L’événement « ' . $event['title'] . ' » a été annulé. Nous sommes désolés pour la gêne occasionnée.',
                '/evenements/' . $id,
                'warning'
            );
        }
        log_activity('Événement modifié', $data['title']);
        flash('success', msg('event.saved'));
        redirect('/administrateur/evenements');
    }

    public function destroy(int $id): void
    {
        $event = $this->findOr404(Event::find($id));
        Event::delete($id);
        delete_upload($event['image']);
        log_activity('Événement supprimé', $event['title']);
        flash('success', msg('event.deleted'));
        redirect('/administrateur/evenements');
    }

    private function validated(?array $event): array
    {
        $data = $this->only(['title', 'description', 'category', 'event_date', 'event_time', 'end_time', 'location', 'capacity', 'organizer', 'association_id', 'status']);
        $v = Validator::make($data, [
            'title'          => 'required|min:5|max:150',
            'description'    => 'required|min:20|max:5000',
            'category'       => 'required|in:' . implode(',', array_keys(type_options('event_category'))),
            'event_date'     => 'required|date' . ($event === null ? '|after_or_equal:today' : ''),
            'event_time'     => 'required|time',
            'end_time'       => 'time',
            'location'       => 'required|max:255',
            'capacity'       => 'required|integer|min_value:1|max_value:100000',
            'organizer'      => 'required|max:150',
            'association_id' => 'integer',
            'status'         => 'required|in:' . implode(',', array_keys(status_map('event'))),
        ], [
            'title' => 'Titre', 'description' => 'Description', 'category' => 'Catégorie', 'event_date' => 'Date',
            'event_time' => 'Heure de début', 'end_time' => 'Heure de fin', 'location' => 'Lieu',
            'capacity' => 'Capacité maximale', 'organizer' => 'Organisateur', 'status' => 'Statut',
        ]);
        if ($data['end_time'] !== '' && $data['event_time'] !== '' && $data['end_time'] <= $data['event_time']) {
            $v->addError('end_time', "L'heure de fin doit être postérieure à l'heure de début.");
        }
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }
        return [
            'title'             => $data['title'],
            'description'       => $data['description'],
            'category'          => $data['category'],
            'event_date'        => $data['event_date'],
            'event_time'        => $data['event_time'],
            'end_time'          => $this->nullable($data['end_time']),
            'location'          => $data['location'],
            'capacity'          => (int) $data['capacity'],
            'organizer'         => $data['organizer'],
            'association_id'    => $data['association_id'] !== '' ? (int) $data['association_id'] : null,
            'requires_approval' => isset($_POST['requires_approval']) ? 1 : 0,
            'status'            => $data['status'],
        ];
    }
}
