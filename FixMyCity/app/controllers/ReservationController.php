<?php
declare(strict_types=1);

/** Module 3 — Réservations de places aux événements. */
final class ReservationController extends Controller
{
    public function store(int $eventId): void
    {
        $seats = (int) $this->input('seats', '1');
        if ($seats < 1 || $seats > 10) {
            $this->backWithErrors(['seats' => 'Vous pouvez réserver entre 1 et 10 places.']);
        }
        $result = Reservation::reserve($eventId, (int) auth_id(), $seats);
        if (!$result['ok']) {
            flash('error', $result['message']);
            redirect('/evenements/' . $eventId);
        }

        $event = Event::find($eventId);
        notify(
            (int) auth_id(),
            $result['status'] === 'pending' ? 'Demande de réservation envoyée' : 'Réservation confirmée',
            sprintf('%s — %d place(s) le %s.', $event['title'], $seats, format_date($event['event_date'])),
            '/reservations',
            $result['status'] === 'pending' ? 'info' : 'success'
        );
        if ($result['status'] === 'pending') {
            Notification::notifyMany(User::idsByRole('admin'), 'Réservation à valider', $event['title'] . ' — ' . auth_user()['full_name'], '/administrateur/evenements/' . $eventId . '/participants', 'warning');
        }
        log_activity('Réservation', $event['title'] . ' (' . $seats . ' place(s))');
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
