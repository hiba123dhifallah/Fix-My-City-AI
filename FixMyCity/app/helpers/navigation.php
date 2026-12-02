<?php
/**
 * Menus de la barre latérale selon le rôle de l'utilisateur.
 * Chaque entrée : [libellé, chemin, icône, (optionnel) paramètres GET requis pour l'état actif]
 * Une entrée chaîne seule représente un titre de section.
 */
declare(strict_types=1);

function sidebar_menu(string $role): array
{
    switch ($role) {
        case 'admin':
            return [
                'Pilotage',
                ['Vue générale', '/administrateur/tableau-de-bord', 'grid'],
                ['Rapports et statistiques', '/administrateur/rapports', 'bar-chart'],
                'Utilisateurs',
                ['Utilisateurs', '/administrateur/utilisateurs', 'users', ['role' => '']],
                ['Citoyens', '/administrateur/utilisateurs?role=citizen', 'user', ['role' => 'citizen']],
                ['Agents', '/administrateur/utilisateurs?role=agent', 'shield', ['role' => 'agent']],
                'Services',
                ['Réclamations', '/administrateur/reclamations', 'flag'],
                ['Catégories', '/administrateur/categories', 'layers'],
                ['Parcs et jardins', '/administrateur/parcs', 'tree'],
                ["Équipes d'intervention", '/administrateur/equipes', 'tool'],
                ['Événements', '/administrateur/evenements', 'calendar'],
                ['Réservations', '/administrateur/reservations', 'ticket'],
                ['Associations', '/administrateur/associations', 'heart'],
                ['Donations', '/administrateur/donations', 'gift'],
                ['Déchets', '/administrateur/dechets', 'trash'],
                ['Recyclage', '/administrateur/recyclage', 'recycle'],
                'Compte',
                ['Notifications', '/notifications', 'bell'],
                ['Paramètres', '/administrateur/parametres', 'settings'],
                ['Mon profil', '/profil', 'user'],
            ];
        case 'agent':
            return [
                'Espace agent',
                ['Tableau de bord', '/agent/tableau-de-bord', 'grid'],
                ['Réclamations', '/agent/reclamations', 'flag'],
                ['Interventions', '/agent/interventions', 'tool'],
                ['Parcs et jardins', '/agent/parcs', 'tree'],
                ['Gestion des déchets', '/agent/dechets', 'trash'],
                ['Campagnes de recyclage', '/agent/campagnes', 'recycle'],
                ['Réponses', '/agent/reponses', 'message'],
                'Compte',
                ['Notifications', '/notifications', 'bell'],
                ['Mon profil', '/profil', 'user'],
            ];
        default:
            return [
                'Mon espace',
                ['Tableau de bord', '/citoyen/tableau-de-bord', 'grid'],
                ['Mes réclamations', '/citoyen/reclamations', 'flag'],
                ['Signaler un problème', '/citoyen/signaler', 'plus'],
                'Services',
                ['Parcs et jardins', '/parcs', 'tree'],
                ['Événements', '/evenements', 'calendar'],
                ['Mes réservations', '/reservations', 'ticket'],
                ['Associations', '/associations', 'heart'],
                ['Donations', '/donations', 'gift'],
                ['Déchets et recyclage', '/recyclage', 'recycle'],
                'Compte',
                ['Notifications', '/notifications', 'bell'],
                ['Mon profil', '/profil', 'user'],
            ];
    }
}

/** Vérifie si une entrée de menu correspond à la page courante. */
function sidebar_is_active(array $item): bool
{
    $path = parse_url($item[1], PHP_URL_PATH);
    if (nav_active($path) !== 'active') {
        return false;
    }
    foreach ($item[3] ?? [] as $key => $value) {
        if (($_GET[$key] ?? '') !== $value) {
            return false;
        }
    }
    return true;
}
