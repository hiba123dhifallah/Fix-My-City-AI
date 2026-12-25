<?php
declare(strict_types=1);

/** Module 3 — Réservations de places aux événements. */
final class ReservationController extends Controller
{
    public function store(int $eventId): void
    {
        $data = $this->only(['first_name', 'last_name', 'cin', 'phone', 'seats']);
        $data['seats'] = (int) $data['seats'];
        $errors = [];

        if ($data['first_name'] === '' || mb_strlen($data['first_name']) < 2 || mb_strlen($data['first_name']) > 60) {
            $errors['first_name'] = 'Veuillez saisir un prénom valide (2 à 60 caractères).';
        }
        if ($data['last_name'] === '' || mb_strlen($data['last_name']) < 2 || mb_strlen($data['last_name']) > 60) {
            $errors['last_name'] = 'Veuillez saisir un nom valide (2 à 60 caractères).';
        }
        if (!preg_match('/^\d{8}$/', $data['cin'])) {
            $errors['cin'] = 'Le numéro CIN doit contenir exactement 8 chiffres.';
        }
        $phone = preg_replace('/[\s.()\-]/', '', $data['phone']);
        $phone = preg_replace('/^\+216/', '', $phone);
        if (!preg_match('/^[24579]\d{7}$/', $phone)) {
            $errors['phone'] = 'Saisissez un numéro tunisien valide (8 chiffres).';
        }
        if ($data['seats'] < 1 || $data['seats'] > 10) {
            $errors['seats'] = 'Vous pouvez réserver entre 1 et 10 places.';
        }
        if ($errors) {
            $old = $data;
            unset($old['cin']); // Ne jamais conserver la CIN dans la session des anciennes valeurs.
            $this->backWithErrors($errors, $old);
        }

        // La CIN est contrôlée puis immédiatement écartée : elle n'est pas stockée.
        $result = Reservation::reserve($eventId, (int) auth_id(), $data['seats'], [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $phone,
        ]);
        if (!$result['ok']) {
            flash('error', $result['message']);
            redirect('/evenements/' . $eventId);
        }

        $event = Event::find($eventId);
        notify(
            (int) auth_id(),
            $result['status'] === 'waitlisted' ? 'Ajout à la liste d’attente' : ($result['status'] === 'pending' ? 'Demande de réservation envoyée' : 'Réservation confirmée'),
            sprintf('%s — %d place(s) le %s.', $event['title'], $data['seats'], format_date($event['event_date'])),
            '/reservations',
            in_array($result['status'], ['pending', 'waitlisted'], true) ? 'info' : 'success'
        );
        if ($result['status'] === 'pending') {
            Notification::notifyMany(User::idsByRole('admin'), 'Réservation à valider', $event['title'] . ' — ' . auth_user()['full_name'], '/administrateur/evenements/' . $eventId . '/participants', 'warning');
        }
        log_activity('Réservation', $event['title'] . ' (' . $data['seats'] . ' place(s))');
        flash('success', $result['message']);
        redirect('/reservations');
    }

    public function mine(): void
    {
        $reservations = Reservation::forUser((int) auth_id());
        foreach ($reservations as &$reservation) {
            $reservation['can_cancel'] = Reservation::canCancel($reservation);
        }
        unset($reservation);
        $this->render('events/my-reservations', ['title' => 'Mes réservations', 'reservations' => $reservations]);
    }

    public function cancel(int $id): void
    {
        $reservation = Reservation::findDetailed($id);
        if ($reservation === null || (int) $reservation['user_id'] !== auth_id()) {
            abort(404);
        }
        if (!Reservation::canCancel($reservation)) {
            flash('error', msg('reservation.cancel_late', ['hours' => RESERVATION_CANCEL_HOURS]));
            redirect('/reservations');
        }
        Reservation::changeStatus($id, 'cancelled', 'Annulée par le participant');
        log_activity('Réservation annulée', $reservation['event_title']);
        flash('success', msg('reservation.cancelled'));
        redirect('/reservations');
    }

    // =========================================================================
    // Administration
    // =========================================================================

    public function forEvent(int $eventId): void
    {
        $event = $this->findOr404(Event::find($eventId));
        $filters = ['event' => $eventId, 'status' => $this->query('status'), 'q' => $this->query('q')];
        $this->render('events/reservations', [
            'title'      => 'Participants — ' . $event['title'],
            'event'      => $event,
            'filters'    => $filters,
            'pagination' => Reservation::paginateAdmin($filters, $this->page()),
            'reserved'   => Event::reservedSeats($eventId),
            'waitlisted' => Reservation::waitlistCountForEvent($eventId),
        ]);
    }

    public function adminIndex(): void
    {
        $filters = ['status' => $this->query('status'), 'q' => $this->query('q')];
        $this->render('events/reservations', [
            'title'      => 'Réservations',
            'event'      => null,
            'filters'    => $filters,
            'pagination' => Reservation::paginateAdmin($filters, $this->page()),
            'reserved'   => null,
            'waitlisted' => Reservation::waitlistCountAll(),
        ]);
    }

    /** Accepter / refuser / annuler une demande de réservation. */
    public function updateStatus(int $id): void
    {
        $status = $this->input('status');
        if (!in_array($status, ['confirmed', 'rejected', 'cancelled'], true)) {
            flash('error', msg('form.invalid'));
            redirect_back('/administrateur/reservations');
        }
        $current = $this->findOr404(Reservation::findDetailed($id));
        try {
            Reservation::changeStatus($id, $status, $this->nullable($this->input('note')));
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect_back();
        }
        $titles = ['confirmed' => 'Réservation confirmée', 'rejected' => 'Réservation refusée', 'cancelled' => 'Réservation annulée'];
        notify(
            (int) $current['user_id'],
            $titles[$status],
            sprintf('Votre réservation pour « %s » est %s.', $current['event_title'], mb_strtolower(status_label('reservation', $status))),
            '/reservations',
            $status === 'confirmed' ? 'success' : 'warning'
        );
        log_activity('Réservation ' . mb_strtolower(status_label('reservation', $status)), $current['event_title']);
        flash('success', msg('reservation.status'));
        redirect_back('/administrateur/reservations');
    }
}
