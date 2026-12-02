<?php
declare(strict_types=1);

/** Pages publiques : accueil, mentions légales, conditions d'utilisation. */
final class HomeController extends Controller
{
    public function index(): void
    {
        // Statistiques réelles issues de la base de données.
        $stats = [
            'complaints'    => Complaint::count(),
            'resolved'      => Complaint::count("status = 'resolved'"),
            'interventions' => ParkIntervention::countCompleted() + WasteReport::count("status = 'resolved'"),
            'citizens'      => User::count("role = 'citizen'"),
            'events'        => Event::countOrganized(),
        ];

        $this->render('home/index', [
            'title'          => 'Accueil',
            'stats'          => $stats,
            'upcomingEvents' => Event::upcoming(3),
            'categories'     => Category::options(),
            'fullWidth'      => true,
        ], 'public');
    }

    public function legal(): void
    {
        $this->render('home/legal', ['title' => 'Mentions légales', 'fullWidth' => true], 'public');
    }

    public function terms(): void
    {
        $this->render('home/terms', ['title' => "Conditions d'utilisation", 'fullWidth' => true], 'public');
    }
}
