<?php
/**
 * Messages, libellés et statuts centralisés (100 % français).
 */
declare(strict_types=1);

/** Message centralisé ; les marqueurs :nom sont remplacés par $replace['nom']. */
function msg(string $key, array $replace = []): string
{
    static $messages = [
        // Général
        'form.invalid'        => 'Le formulaire contient des erreurs. Veuillez les corriger.',
        'csrf.invalid'        => 'Votre session a expiré ou la requête est invalide. Veuillez réessayer.',
        'error.403'           => "Vous n'avez pas l'autorisation d'accéder à cette page.",
        'error.404'           => "La page demandée n'existe pas ou a été déplacée.",
        'error.405'           => "Cette action n'est pas autorisée de cette manière.",
        'error.500'           => 'Une erreur inattendue est survenue. Veuillez réessayer plus tard.',
        'error.503'           => 'Le service est momentanément indisponible.',
        'db.unavailable'      => 'Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré et que la base « fixmycity » a été importée.',
        'saved'               => 'Les modifications ont été enregistrées.',
        'created'             => 'Élément créé avec succès.',
        'deleted'             => 'Élément supprimé avec succès.',
        'delete.in_use'       => 'Suppression impossible : cet élément est encore utilisé.',

        // Authentification
        'auth.required'       => 'Veuillez vous connecter pour accéder à cette page.',
        'auth.invalid'        => 'Adresse e-mail ou mot de passe incorrect.',
        'auth.inactive'       => 'Votre compte est désactivé. Contactez l’administration.',
        'auth.welcome'        => 'Bienvenue, :name !',
        'auth.registered'     => 'Votre compte a été créé avec succès. Bienvenue sur FixMyCity !',
        'auth.logout'         => 'Vous avez été déconnecté.',
        'auth.email_taken'    => 'Cette adresse e-mail est déjà utilisée.',
        'auth.too_many'       => 'Trop de tentatives de connexion. Réessayez dans quelques minutes.',
        'auth.reset_sent'     => 'Si un compte correspond à cette adresse, un lien de réinitialisation a été généré.',
        'auth.reset_invalid'  => 'Ce lien de réinitialisation est invalide ou a expiré.',
        'auth.reset_done'     => 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.',
        'auth.already'        => 'Vous êtes déjà connecté.',

        // Profil
        'profile.updated'     => 'Votre profil a été mis à jour.',
        'password.updated'    => 'Votre mot de passe a été modifié.',
        'password.wrong'      => 'Le mot de passe actuel est incorrect.',

        // Fichiers
        'upload.required'     => 'Veuillez ajouter une image.',
        'upload.too_large'    => 'Le fichier est trop volumineux (3 Mo maximum).',
        'upload.invalid_type' => 'Format non autorisé. Formats acceptés : JPG, PNG, WEBP.',
        'upload.failed'       => "L'envoi du fichier a échoué. Veuillez réessayer.",
        'upload.invalid'      => 'Fichier invalide.',

        // Réclamations
        'complaint.created'   => 'Votre réclamation :ref a été envoyée. Vous serez notifié de son traitement.',
        'complaint.updated'   => 'Votre réclamation a été modifiée.',
        'complaint.deleted'   => 'Votre réclamation a été supprimée.',
        'complaint.locked'    => 'Cette réclamation est déjà en cours de traitement et ne peut plus être modifiée.',
        'complaint.status'    => 'Le statut de la réclamation a été mis à jour.',
        'complaint.assigned'  => 'La réclamation a été affectée au service sélectionné.',
        'complaint.taken'     => 'Vous avez pris en charge cette réclamation.',
        'complaint.agent'     => "L'agent responsable a été affecté.",
        'response.added'      => 'Votre réponse a été envoyée au citoyen.',

        // Parcs
        'park.created'        => 'Votre signalement :ref a été envoyé aux services des espaces verts.',
        'park.updated'        => "L'intervention a été mise à jour.",
        'team.saved'          => "L'équipe d'intervention a été enregistrée.",
        'team.deleted'        => "L'équipe a été supprimée.",

        // Événements
        'event.saved'         => "L'événement a été enregistré.",
        'event.deleted'       => "L'événement a été supprimé.",
        'event.full'          => 'Désolé, il ne reste plus assez de places pour cet événement.',
        'event.closed'        => "Les réservations ne sont pas ouvertes pour cet événement.",
        'event.past'          => 'Cet événement est déjà passé.',
        'reservation.created' => 'Votre réservation est confirmée. À bientôt !',
        'reservation.pending' => "Votre demande de réservation a été envoyée. Elle sera validée par l'organisateur.",
        'reservation.exists'  => 'Vous avez déjà une réservation pour cet événement.',
        'reservation.cancelled' => 'Votre réservation a été annulée.',
        'reservation.cancel_late' => 'Annulation impossible : elle doit être faite au moins :hours h avant le début de l’événement.',
        'reservation.status'  => 'La réservation a été mise à jour.',

        // Associations & dons
        'association.submitted' => "Votre demande d'inscription a été envoyée. Elle sera examinée par l'administration.",
        'association.exists'  => 'Vous gérez déjà une association.',
        'association.updated' => 'Le profil de l’association a été mis à jour.',
        'association.status'  => "Le statut de l'association a été mis à jour.",
        'association.not_approved' => "Votre association doit être validée par l'administration avant de pouvoir publier.",
        'activity.added'      => "L'activité a été publiée.",
        'activity.deleted'    => "L'activité a été supprimée.",
        'campaign.saved'      => 'La campagne de dons a été enregistrée.',
        'campaign.update_added' => 'La mise à jour a été publiée.',
        'campaign.closed'     => "Cette campagne n'accepte plus de contributions.",
        'donation.created'    => 'Merci ! Votre promesse de don de :amount a été enregistrée.',
        'donation.status'     => 'La contribution a été mise à jour.',

        // Déchets & recyclage
        'waste.created'       => 'Votre signalement :ref a été transmis au service propreté.',
        'waste.updated'       => 'Le signalement a été mis à jour.',
        'recycling.joined'    => 'Votre participation à la campagne est enregistrée. Merci !',
        'recycling.left'      => 'Votre participation a été annulée.',
        'recycling.full'      => 'Cette campagne a atteint son nombre maximal de participants.',
        'recycling.already'   => 'Vous participez déjà à cette campagne.',
        'recycling.saved'     => 'La campagne de recyclage a été enregistrée.',
        'point.saved'         => 'Le point de collecte a été enregistré.',

        // Administration
        'user.created'        => "L'utilisateur a été créé.",
        'user.updated'        => "L'utilisateur a été mis à jour.",
        'user.deleted'        => "L'utilisateur a été supprimé.",
        'user.self'           => 'Vous ne pouvez pas effectuer cette action sur votre propre compte.',
        'user.toggled'        => "Le statut du compte a été modifié.",
        'settings.saved'      => 'Les paramètres ont été enregistrés.',
        'notifications.read'  => 'Toutes les notifications ont été marquées comme lues.',
    ];

    $text = $messages[$key] ?? $key;
    foreach ($replace as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}

/**
 * Statuts par module : valeur => [libellé, couleur du badge].
 * Couleurs : warning, info, primary, purple, success, danger, neutral.
 */
function status_map(string $group): array
{
    static $maps = [
        'complaint' => [
            'pending'     => ['En attente', 'warning'],
            'analysis'    => ["En cours d'analyse", 'info'],
            'accepted'    => ['Acceptée', 'primary'],
            'in_progress' => ['En cours de traitement', 'purple'],
            'resolved'    => ['Résolue', 'success'],
            'rejected'    => ['Refusée', 'danger'],
        ],
        'park' => [
            'pending'     => ['En attente', 'warning'],
            'validated'   => ['Validée', 'info'],
            'scheduled'   => ['Programmée', 'primary'],
            'in_progress' => ['En cours', 'purple'],
            'completed'   => ['Terminée', 'success'],
            'rejected'    => ['Refusée', 'danger'],
        ],
        'event' => [
            'draft'     => ['Brouillon', 'neutral'],
            'published' => ['Publié', 'success'],
            'cancelled' => ['Annulé', 'danger'],
            'completed' => ['Terminé', 'info'],
        ],
        'reservation' => [
            'pending'   => ['En attente', 'warning'],
            'confirmed' => ['Confirmée', 'success'],
            'rejected'  => ['Refusée', 'danger'],
            'cancelled' => ['Annulée', 'neutral'],
        ],
        'association' => [
            'pending'   => ['En attente de validation', 'warning'],
            'approved'  => ['Validée', 'success'],
            'rejected'  => ['Refusée', 'danger'],
            'suspended' => ['Suspendue', 'neutral'],
        ],
        'campaign' => [
            'draft'     => ['Brouillon', 'neutral'],
            'active'    => ['En cours', 'success'],
            'completed' => ['Terminée', 'info'],
            'cancelled' => ['Annulée', 'danger'],
        ],
        'donation' => [
            'pledged'   => ['Promesse de don', 'warning'],
            'confirmed' => ['Reçu', 'success'],
            'cancelled' => ['Annulé', 'neutral'],
        ],
        'waste' => [
            'pending'     => ['En attente', 'warning'],
            'in_progress' => ['En cours de traitement', 'purple'],
            'resolved'    => ['Traité', 'success'],
            'rejected'    => ['Refusé', 'danger'],
        ],
        'recycling' => [
            'upcoming'  => ['À venir', 'primary'],
            'ongoing'   => ['En cours', 'purple'],
            'completed' => ['Terminée', 'success'],
            'cancelled' => ['Annulée', 'danger'],
        ],
        'role' => [
            'citizen' => ['Citoyen', 'success'],
            'agent'   => ['Agent municipal', 'info'],
            'admin'   => ['Administrateur', 'purple'],
        ],
        'priority' => [
            'low'    => ['Basse', 'neutral'],
            'normal' => ['Normale', 'info'],
            'high'   => ['Haute', 'warning'],
            'urgent' => ['Urgente', 'danger'],
        ],
        'active' => [
            '1' => ['Actif', 'success'],
            '0' => ['Désactivé', 'neutral'],
        ],
    ];
    return $maps[$group] ?? [];
}

/** Types / listes de valeurs fixes par module. */
function type_options(string $group): array
{
    static $types = [
        'park_issue' => [
            'damaged_tree'       => 'Arbre endommagé',
            'damaged_plants'     => 'Plantes détériorées',
            'broken_bench'       => 'Banc cassé',
            'irrigation'         => "Problème d'arrosage",
            'playground'         => 'Équipement de jeux endommagé',
            'cleanliness'        => 'Problème de propreté',
            'garden_degradation' => 'Dégradation du jardin',
            'other'              => 'Autre problème',
        ],
        'waste_report' => [
            'illegal_dump'     => 'Dépôt sauvage',
            'overflowing_bin'  => 'Poubelle débordante',
            'uncollected'      => 'Déchets non collectés',
            'street_pollution' => 'Pollution de la rue',
            'green_space'      => 'Déchets dans un espace vert',
        ],
        'event_category' => [
            'festival'    => 'Festival',
            'sport'       => 'Activité sportive',
            'culture'     => 'Atelier culturel',
            'environment' => 'Journée environnementale',
            'awareness'   => 'Campagne de sensibilisation',
            'association' => 'Activité associative',
        ],
    ];
    return $types[$group] ?? [];
}

function type_label(string $group, ?string $value): string
{
    return type_options($group)[$value] ?? (string) $value;
}
