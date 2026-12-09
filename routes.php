<?php
/**
 * Table de routage de FixMyCity.
 * 3e argument : null = public, [] = connecté, ['role', ...] = rôles autorisés.
 *
 * @var Router $router
 */
declare(strict_types=1);

$citizen = ['citizen'];
$agent   = ['agent', 'admin'];
$admin   = ['admin'];
$any     = [];

// --- Pages publiques -------------------------------------------------------
$router->get('/', [HomeController::class, 'index']);
$router->get('/accueil', [HomeController::class, 'index']);
$router->get('/mentions-legales', [HomeController::class, 'legal']);
$router->get('/conditions-utilisation', [HomeController::class, 'terms']);

// --- Authentification ------------------------------------------------------
$router->get('/connexion', [AuthController::class, 'showSignin']);
$router->post('/connexion', [AuthController::class, 'signin']);
$router->get('/inscription', [AuthController::class, 'showSignup']);
$router->post('/inscription', [AuthController::class, 'signup']);
$router->get('/mot-de-passe-oublie', [AuthController::class, 'showForgot']);
$router->post('/mot-de-passe-oublie', [AuthController::class, 'forgot']);
$router->get('/reinitialiser-mot-de-passe', [AuthController::class, 'showReset']);
$router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'reset']);
$router->post('/deconnexion', [AuthController::class, 'logout'], $any);
$router->get('/tableau-de-bord', [DashboardController::class, 'redirectByRole'], $any);

// --- Assistant IA (analyse de photos) ---------------------------------------
$router->get('/assistant-ia', [AssistantController::class, 'index'], $any);
$router->post('/assistant-ia/message', [AssistantController::class, 'send'], $any);
$router->post('/assistant-ia/nouvelle', [AssistantController::class, 'reset'], $any);

// --- Profil & notifications (tous les rôles) --------------------------------
$router->get('/profil', [UserController::class, 'profile'], $any);
$router->post('/profil', [UserController::class, 'updateProfile'], $any);
$router->post('/profil/mot-de-passe', [UserController::class, 'updatePassword'], $any);
$router->get('/notifications', [DashboardController::class, 'notifications'], $any);
$router->post('/notifications/tout-lire', [DashboardController::class, 'markAllRead'], $any);
$router->post('/notifications/{id}/lire', [DashboardController::class, 'markRead'], $any);

// --- Espace citoyen : réclamations ------------------------------------------
$router->get('/citoyen/tableau-de-bord', [DashboardController::class, 'citizen'], $citizen);
$router->get('/citoyen/reclamations', [ComplaintController::class, 'index'], $citizen);
$router->get('/citoyen/signaler', [ComplaintController::class, 'create'], $citizen);
$router->post('/citoyen/signaler', [ComplaintController::class, 'store'], $citizen);
$router->get('/citoyen/reclamations/{id}', [ComplaintController::class, 'show'], $citizen);
$router->get('/citoyen/reclamations/{id}/modifier', [ComplaintController::class, 'edit'], $citizen);
$router->post('/citoyen/reclamations/{id}/modifier', [ComplaintController::class, 'update'], $citizen);
$router->post('/citoyen/reclamations/{id}/supprimer', [ComplaintController::class, 'destroy'], $citizen);

// --- Parcs et jardins --------------------------------------------------------
$router->get('/parcs', [ParkInterventionController::class, 'index']);
$router->get('/parcs/signaler', [ParkInterventionController::class, 'create'], $citizen);
$router->post('/parcs/signaler', [ParkInterventionController::class, 'store'], $citizen);
$router->get('/parcs/signalements/{id}', [ParkInterventionController::class, 'show'], $any);

// --- Événements & réservations ----------------------------------------------
$router->get('/evenements', [EventController::class, 'index']);
$router->get('/evenements/{id}', [EventController::class, 'show']);
$router->post('/evenements/{id}/reserver', [ReservationController::class, 'store'], $citizen);
$router->get('/reservations', [ReservationController::class, 'mine'], $citizen);
$router->post('/reservations/{id}/annuler', [ReservationController::class, 'cancel'], $citizen);

// --- Associations & donations ------------------------------------------------
$router->get('/associations', [AssociationController::class, 'index']);
$router->get('/associations/inscription', [AssociationController::class, 'create'], $citizen);
$router->post('/associations/inscription', [AssociationController::class, 'store'], $citizen);
$router->get('/associations/mon-espace', [AssociationController::class, 'dashboard'], $citizen);
$router->post('/associations/mon-espace/profil', [AssociationController::class, 'update'], $citizen);
$router->post('/associations/mon-espace/activites', [AssociationController::class, 'storeActivity'], $citizen);
$router->post('/associations/activites/{id}/supprimer', [AssociationController::class, 'destroyActivity'], $citizen);
$router->get('/associations/{id}', [AssociationController::class, 'show']);

$router->get('/donations', [DonationController::class, 'index']);
$router->get('/donations/creer', [DonationController::class, 'create'], $citizen);
$router->post('/donations/creer', [DonationController::class, 'store'], $citizen);
$router->get('/donations/{id}', [DonationController::class, 'show']);
$router->get('/donations/{id}/modifier', [DonationController::class, 'edit'], $citizen);
$router->post('/donations/{id}/modifier', [DonationController::class, 'update'], $citizen);
$router->post('/donations/{id}/contribuer', [DonationController::class, 'donate'], $citizen);
$router->post('/donations/{id}/actualites', [DonationController::class, 'storeUpdate'], $citizen);
$router->post('/contributions/{id}/statut', [DonationController::class, 'updateDonationStatus'], $citizen);

// --- Déchets & recyclage ----------------------------------------------------
$router->get('/recyclage', [RecyclingController::class, 'index']);
$router->get('/recyclage/signaler', [WasteController::class, 'create'], $citizen);
$router->post('/recyclage/signaler', [WasteController::class, 'store'], $citizen);
$router->get('/recyclage/campagnes', [RecyclingController::class, 'campaigns']);
$router->post('/recyclage/campagnes/{id}/participer', [RecyclingController::class, 'join'], $citizen);
$router->post('/recyclage/campagnes/{id}/annuler', [RecyclingController::class, 'leave'], $citizen);
$router->get('/recyclage/points-de-collecte', [RecyclingController::class, 'points']);

// --- Espace agent ------------------------------------------------------------
$router->get('/agent/tableau-de-bord', [DashboardController::class, 'agent'], ['agent']);
$router->get('/agent/reclamations', [ComplaintController::class, 'agentIndex'], $agent);
$router->get('/agent/reclamations/{id}', [ComplaintController::class, 'agentShow'], $agent);
$router->post('/agent/reclamations/{id}/statut', [ComplaintController::class, 'updateStatus'], $agent);
$router->post('/agent/reclamations/{id}/service', [ComplaintController::class, 'assignDepartment'], $agent);
$router->post('/agent/reclamations/{id}/prendre-en-charge', [ComplaintController::class, 'takeOver'], $agent);
$router->post('/agent/reclamations/{id}/reponses', [ResponseController::class, 'store'], $agent);
$router->get('/agent/reponses', [ResponseController::class, 'index'], $agent);
$router->get('/agent/interventions', [ParkInterventionController::class, 'agenda'], $agent);
$router->get('/agent/parcs', [ParkInterventionController::class, 'manage'], $agent);
$router->post('/agent/parcs/{id}', [ParkInterventionController::class, 'updateIntervention'], $agent);
$router->get('/agent/dechets', [WasteController::class, 'manage'], $agent);
$router->post('/agent/dechets/{id}', [WasteController::class, 'updateReport'], $agent);
$router->get('/agent/campagnes', [RecyclingController::class, 'manage'], $agent);
$router->post('/agent/campagnes', [RecyclingController::class, 'storeCampaign'], $agent);
$router->post('/agent/campagnes/{id}', [RecyclingController::class, 'updateCampaign'], $agent);
$router->post('/agent/campagnes/{id}/supprimer', [RecyclingController::class, 'destroyCampaign'], $agent);

// --- Espace administrateur ----------------------------------------------------
$router->get('/administrateur/tableau-de-bord', [DashboardController::class, 'admin'], $admin);
$router->get('/administrateur/utilisateurs', [UserController::class, 'index'], $admin);
$router->get('/administrateur/utilisateurs/creer', [UserController::class, 'create'], $admin);
$router->post('/administrateur/utilisateurs/creer', [UserController::class, 'store'], $admin);
$router->get('/administrateur/utilisateurs/{id}/modifier', [UserController::class, 'edit'], $admin);
$router->post('/administrateur/utilisateurs/{id}/modifier', [UserController::class, 'update'], $admin);
$router->post('/administrateur/utilisateurs/{id}/statut', [UserController::class, 'toggle'], $admin);
$router->post('/administrateur/utilisateurs/{id}/supprimer', [UserController::class, 'destroy'], $admin);

$router->get('/administrateur/reclamations', [AdminController::class, 'complaints'], $admin);
$router->post('/administrateur/reclamations/{id}/agent', [ComplaintController::class, 'assignAgent'], $admin);
$router->post('/administrateur/reclamations/{id}/supprimer', [ComplaintController::class, 'adminDestroy'], $admin);

$router->get('/administrateur/categories', [AdminController::class, 'categories'], $admin);
$router->post('/administrateur/categories', [AdminController::class, 'saveCategory'], $admin);
$router->post('/administrateur/categories/{id}/supprimer', [AdminController::class, 'deleteCategory'], $admin);
$router->post('/administrateur/services', [AdminController::class, 'saveDepartment'], $admin);
$router->post('/administrateur/services/{id}/supprimer', [AdminController::class, 'deleteDepartment'], $admin);
$router->post('/administrateur/categories-dechets', [AdminController::class, 'saveWasteCategory'], $admin);
$router->post('/administrateur/categories-dechets/{id}/supprimer', [AdminController::class, 'deleteWasteCategory'], $admin);

$router->get('/administrateur/parcs', [ParkInterventionController::class, 'manage'], $admin);
$router->get('/administrateur/equipes', [ParkInterventionController::class, 'teams'], $admin);
$router->post('/administrateur/equipes', [ParkInterventionController::class, 'saveTeam'], $admin);
$router->post('/administrateur/equipes/{id}/supprimer', [ParkInterventionController::class, 'destroyTeam'], $admin);

$router->get('/administrateur/evenements', [EventController::class, 'adminIndex'], $admin);
$router->get('/administrateur/evenements/creer', [EventController::class, 'create'], $admin);
$router->post('/administrateur/evenements/creer', [EventController::class, 'store'], $admin);
$router->get('/administrateur/evenements/{id}/modifier', [EventController::class, 'edit'], $admin);
$router->post('/administrateur/evenements/{id}/modifier', [EventController::class, 'update'], $admin);
$router->post('/administrateur/evenements/{id}/supprimer', [EventController::class, 'destroy'], $admin);
$router->get('/administrateur/evenements/{id}/participants', [ReservationController::class, 'forEvent'], $admin);
$router->get('/administrateur/reservations', [ReservationController::class, 'adminIndex'], $admin);
$router->post('/administrateur/reservations/{id}/statut', [ReservationController::class, 'updateStatus'], $admin);

$router->get('/administrateur/associations', [AssociationController::class, 'adminIndex'], $admin);
$router->post('/administrateur/associations/{id}/statut', [AssociationController::class, 'updateStatus'], $admin);
$router->get('/administrateur/donations', [DonationController::class, 'adminIndex'], $admin);
$router->post('/administrateur/donations/{id}/statut', [DonationController::class, 'updateCampaignStatus'], $admin);

$router->get('/administrateur/dechets', [WasteController::class, 'manage'], $admin);
$router->get('/administrateur/recyclage', [AdminController::class, 'recycling'], $admin);
$router->post('/administrateur/points-de-collecte', [RecyclingController::class, 'savePoint'], $admin);
$router->post('/administrateur/points-de-collecte/{id}/supprimer', [RecyclingController::class, 'destroyPoint'], $admin);

$router->get('/administrateur/rapports', [AdminController::class, 'reports'], $admin);
$router->get('/administrateur/rapports/export', [AdminController::class, 'export'], $admin);
$router->get('/administrateur/parametres', [AdminController::class, 'settings'], $admin);
$router->post('/administrateur/parametres', [AdminController::class, 'saveSettings'], $admin);
