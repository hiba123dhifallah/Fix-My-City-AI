<?php
declare(strict_types=1);

/** Tableaux de bord (citoyen, agent, administrateur) et notifications. */
final class DashboardController extends Controller
{
    public function redirectByRole(): void
    {
        redirect(dashboard_path());
    }

    public function citizen(): void
    {
        $userId = (int) auth_id();
        $this->render('citizen/dashboard', [
            'title'             => 'Tableau de bord',
            'stats'             => Complaint::statsForUser($userId),
            'recentComplaints'  => Complaint::latestForUser($userId, 5),
            'notifications'     => Notification::latestForUser($userId, 5),
            'upcomingEvents'    => Event::upcoming(3),
            'recyclingCampaigns' => RecyclingCampaign::upcoming(3),
            'reservationsCount' => Reservation::upcomingCountForUser($userId),
            'parkReports'       => count(ParkIntervention::forUser($userId)),
        ]);
    }

    public function agent(): void
    {
        $agent = auth_user();
        $parkStats = ParkIntervention::countByStatus();
        $this->render('agent/dashboard', [
            'title'            => 'Tableau de bord agent',
            'stats'            => Complaint::statsForAgent($agent),
            'parkStats'        => $parkStats,
            'wasteStats'       => WasteReport::countByStatus(),
            'latestComplaints' => Complaint::latest(6, $agent),
            'agenda'           => array_slice(ParkIntervention::agenda((int) $agent['id']), 0, 5),
            'department'       => $agent['department_id'] ? Department::find((int) $agent['department_id']) : null,
        ]);
    }

    public function admin(): void
    {
        $this->render('admin/dashboard', [
            'title'          => 'Vue générale',
            'usersByRole'    => User::countByRole(),
            'complaintStats' => Complaint::countByStatus(),
            'parkStats'      => ParkIntervention::countByStatus(),
            'wasteStats'     => WasteReport::countByStatus(),
            'associations'   => Association::countByStatus(),
            'donations'      => DonationCampaign::totals(),
            'eventsCount'    => Event::countOrganized(),
            'monthly'        => Complaint::monthlyCounts(6),
            'byCategory'     => Complaint::countByCategory(),
            'latest'         => Complaint::latest(6),
            'activity'       => ActivityLog::latest(8),
            'avgResolution'  => Complaint::averageResolutionDays(),
        ]);
    }

    public function notifications(): void
    {
        $unreadOnly = $this->query('filtre') === 'non-lues';
        $this->render('common/notifications', [
            'title'         => 'Notifications',
            'pagination'    => Notification::paginateForUser((int) auth_id(), $this->page(), $unreadOnly),
            'unreadOnly'    => $unreadOnly,
        ]);
    }

    /** Marque une notification comme lue puis redirige vers son lien (ou JSON en AJAX). */
    public function markRead(int $id): void
    {
        $notification = Notification::markRead($id, (int) auth_id());
        if (is_ajax()) {
            json_response(['ok' => $notification !== null, 'unread' => Notification::unreadCount((int) auth_id())]);
        }
        if ($notification === null) {
            abort(404);
        }
        $link = (string) $notification['link'];
        redirect($link !== '' && strpos($link, '/') === 0 && strpos($link, '//') !== 0 ? $link : '/notifications');
    }

    public function markAllRead(): void
    {
        Notification::markAllRead((int) auth_id());
        if (is_ajax()) {
            json_response(['ok' => true, 'unread' => 0]);
        }
        flash('success', msg('notifications.read'));
        redirect_back('/notifications');
    }
}
