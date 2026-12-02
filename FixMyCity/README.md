# FixMyCity

**Plateforme intelligente de gestion des réclamations et services municipaux**
*« Ensemble, améliorons notre ville. »*

FixMyCity met en relation les citoyens, les associations et les services municipaux :
signalement de problèmes avec photo et localisation, suivi du traitement, interventions
dans les parcs, événements et réservations, associations et dons, déchets et recyclage.

Application **100 % en français**, développée en **PHP 8 natif (MVC)**, **MySQL / PDO**,
**HTML5, CSS3 et JavaScript natif** — sans framework.

---

## Sommaire

1. [Fonctionnalités](#1-fonctionnalités)
2. [Installation avec XAMPP](#2-installation-avec-xampp)
3. [Comptes de démonstration](#3-comptes-de-démonstration)
4. [Architecture](#4-architecture)
5. [Rôles et règles d'accès](#5-rôles-et-règles-daccès)
6. [Sécurité](#6-sécurité)
7. [Principales routes](#7-principales-routes)
8. [Limitations connues](#8-limitations-connues)

---

## 1. Fonctionnalités

| Module | Citoyen | Agent municipal | Administrateur |
|---|---|---|---|
| **Authentification** | Inscription, connexion, mot de passe oublié, profil | Connexion, profil | Connexion, profil |
| **Réclamations** | Signaler (photo, catégorie, adresse + carte), suivre, modifier / supprimer tant qu'en attente, consulter réponses et historique | Filtrer, consulter photo et carte, prendre en charge, affecter un service, changer statut et priorité, répondre | Tout voir, affecter un agent, supprimer, exporter en CSV |
| **Parcs et jardins** | Signaler (8 types de problèmes), suivre | Valider, affecter une équipe, programmer une date, compte rendu, photo après intervention, agenda | Gérer les équipes (CRUD, responsable) |
| **Événements** | Consulter, réserver (1 à 10 places), annuler jusqu'à 24 h avant | — | CRUD événements, capacité, participants, accepter / refuser les demandes |
| **Associations** | Inscrire son association, publier des activités, profil | — | Valider / refuser (motif) / suspendre |
| **Donations** | Promesse de don, mes contributions | — | Superviser les campagnes, changer leur statut |
| **Déchets et recyclage** | Signaler, guide du tri, points de collecte (carte), participer aux campagnes | Traiter les signalements, CRUD campagnes, participants | Points de collecte (CRUD), catégories de tri |
| **Tableaux de bord** | Statistiques, activités, notifications, événements, campagnes | Réclamations reçues / à traiter, interventions | Statistiques globales, graphiques, journal d'activité |
| **Notifications** | Changements de statut, réponses, réservations… | Nouvelles réclamations du service | Associations à valider, réservations à confirmer |

Autres fonctionnalités : page d'accueil avec statistiques **réelles** issues de MySQL,
recherche dynamique, filtres, pagination, modales, confirmations avant suppression,
notifications animées, compteurs animés, états vides illustrés, prévisualisation des
photos (glisser-déposer), design responsive (ordinateur, tablette, smartphone),
rapports et export CSV, paramètres du site, journal d'activité.

---

## 2. Installation avec XAMPP

### Prérequis
- **XAMPP** avec PHP **8.0 ou supérieur** (testé avec PHP 8.0.30 et MariaDB 10.4)
- Extensions PHP : `pdo_mysql`, `fileinfo`, `mbstring` (activées par défaut dans XAMPP)
- Module Apache `mod_rewrite` (activé par défaut dans XAMPP)

### Étapes

1. **Installer XAMPP** depuis <https://www.apachefriends.org/fr/> (Windows, macOS ou Linux).

2. **Démarrer Apache et MySQL** depuis le panneau de contrôle XAMPP (boutons *Start*).

3. **Placer le projet dans `htdocs`** : copier le dossier `FixMyCity` dans
   `C:\xampp\htdocs\` (Windows) ou `/Applications/XAMPP/htdocs/` (macOS).
   Le chemin final doit être `C:\xampp\htdocs\FixMyCity\`.

4. **Importer la base de données** :
   - ouvrir <http://localhost/phpmyadmin> ;
   - onglet **Importer** → choisir `FixMyCity/database/fixmycity.sql` → **Exécuter**.

   Le script crée automatiquement la base `fixmycity` (InnoDB, utf8mb4), les 24 tables et
   les données de démonstration. Il peut être réimporté pour réinitialiser la base.

5. **Configurer la connexion MySQL** (seulement si nécessaire) : les valeurs par défaut de
   XAMPP sont déjà renseignées dans `config/config.php` (`root`, sans mot de passe, port 3306).
   Pour les modifier sans toucher à ce fichier, créer `config/config.local.php` :
   ```php
   <?php
   define('DB_PASS', 'mon_mot_de_passe');
   define('DB_PORT', 3306);
   ```

6. **Accéder au site** : <http://localhost/FixMyCity/>
   (l'URL de base est détectée automatiquement ; `http://localhost/FixMyCity/public/`
   fonctionne également, ainsi qu'un VirtualHost pointant sur le dossier `public/`).

7. **Tester les différents rôles** avec les comptes ci-dessous. En mode développement,
   la page de connexion propose aussi un encadré « Comptes de démonstration » qui
   remplit automatiquement le formulaire.

> **Passage en production** : dans `config/config.php` (ou `config.local.php`), définir
> `APP_ENV` à `production` (masque les erreurs détaillées, les comptes de démonstration
> et le lien de réinitialisation affiché à l'écran), changer tous les mots de passe de
> démonstration et utiliser HTTPS.

---

## 3. Comptes de démonstration

| Rôle | E-mail | Mot de passe | Remarque |
|---|---|---|---|
| Administrateur | `admin@fixmycity.local` | `Admin@2026` | Accès complet |
| Agent (Voirie) | `agent@fixmycity.local` | `Agent@2026` | Service Voirie et travaux publics |
| Agent (Espaces verts) | `agent.verts@fixmycity.local` | `Agent@2026` | Responsable des équipes de jardinage |
| Agent (Propreté) | `agent.proprete@fixmycity.local` | `Agent@2026` | Déchets et campagnes de recyclage |
| Citoyen | `citoyen@fixmycity.local` | `Citoyen@2026` | Réclamations, réservations, dons |
| Citoyen + association validée | `omar.tazi@fixmycity.local` | `Citoyen@2026` | Gère « Green Casa » |
| Citoyen + association validée | `hassan.chraibi@fixmycity.local` | `Citoyen@2026` | Gère « Solidarité Quartier » |
| Citoyen + association en attente | `leila.bennani@fixmycity.local` | `Citoyen@2026` | « Jeunes Talents » à valider |

Tous les mots de passe sont stockés sous forme de **hash bcrypt** (`password_hash`).
Les dates des données de démonstration sont relatives à la date d'import : les
événements et campagnes restent « à venir ».

---

## 4. Architecture

Architecture **MVC** stricte avec contrôleur frontal unique :

```
FixMyCity/
├── .htaccess                 # Redirige tout vers public/ (app/, config/, database/ inaccessibles)
├── app/
│   ├── bootstrap.php         # Configuration, autoload, helpers, session
│   ├── routes.php            # Table de routage (URL en français)
│   ├── core/                 # Router (+ CSRF, rôles) et View (layouts)
│   ├── controllers/          # 14 contrôleurs (Auth, Complaint, Event, Admin…)
│   ├── models/               # Database (PDO), Model (CRUD générique) + 19 modèles
│   ├── views/                # Vues par espace + layouts + partials réutilisables
│   ├── middleware/           # AuthMiddleware, RoleMiddleware
│   └── helpers/              # functions, validators, messages (textes centralisés),
│                             # navigation (menus par rôle), icons (SVG intégrés)
├── config/config.php         # Configuration centralisée
├── database/fixmycity.sql    # Schéma complet + données de démonstration
└── public/                   # Seul dossier exposé
    ├── index.php             # Contrôleur frontal
    ├── .htaccess             # Réécriture d'URL + en-têtes de sécurité
    ├── assets/css|js|images
    └── uploads/              # Photos envoyées (exécution de scripts interdite)
```

- **Models** : toutes les requêtes SQL (PDO, requêtes préparées). Aucune requête dans les vues.
- **Controllers** : validation serveur, contrôle d'accès, coordination modèles / vues.
- **Views** : affichage uniquement ; les textes et statuts sont centralisés dans
  `app/helpers/messages.php`.

### Base de données (24 tables InnoDB, utf8mb4)

Les 19 tables demandées : `users`, `categories`, `departments`, `complaints`, `responses`,
`notifications`, `park_interventions`, `intervention_teams`, `intervention_updates`,
`events`, `event_reservations`, `associations`, `donation_campaigns`, `donations`,
`waste_categories`, `waste_reports`, `recycling_campaigns`, `recycling_points`,
`recycling_participants`.

Tables complémentaires : `complaint_history` (historique des statuts),
`association_activities` (activités publiées), `campaign_updates` (actualités des campagnes),
`activity_logs` (journal d'activité), `settings` (paramètres du site).

Clés primaires et étrangères (`ON DELETE CASCADE / SET NULL / RESTRICT` selon le cas),
index, contraintes `UNIQUE` et `CHECK`, colonnes `created_at` / `updated_at`.

### Bibliothèques externes

- **Leaflet 1.9.4** (cartes OpenStreetMap) : seule bibliothèque JavaScript, chargée
  **dynamiquement** uniquement sur les pages contenant une carte. Justification : aucune
  solution native ne permet d'afficher une carte interactive. Sans Internet, un message
  de repli s'affiche et la saisie d'adresse reste possible.
- **Google Fonts** (Inter, Plus Jakarta Sans) : chargement non bloquant, repli sur les
  polices système hors connexion.

Icônes, graphiques (barres, anneaux) et illustrations : SVG et CSS natifs, sans dépendance.

---

## 5. Rôles et règles d'accès

- **Inscription publique → toujours « citoyen »** : le rôle n'est jamais lu depuis le
  formulaire. Seul un administrateur peut créer des agents ou des administrateurs.
- **Citoyen** : n'accède qu'à ses propres réclamations, signalements et réservations
  (un identifiant d'un autre citoyen renvoie une erreur 404).
  Une réclamation n'est modifiable / supprimable que tant qu'elle est « En attente ».
- **Agent municipal** :
  - *voit* les réclamations de son service, celles qui lui sont affectées et celles pas
    encore orientées ;
  - *modifie* une réclamation uniquement si elle lui est affectée, ou si elle n'est
    affectée à personne et relève de son service (ou n'est pas orientée). Le premier agent
    qui agit sur un dossier libre en devient responsable ;
  - même principe pour les interventions dans les parcs (ou s'il dirige l'équipe affectée)
    et les signalements de déchets.
- **Administrateur** : accès complet ; ne peut ni se supprimer, ni se désactiver, ni
  retirer son propre rôle.
- **Associations** : invisibles publiquement et sans campagne tant qu'elles ne sont pas
  validées par l'administration ; seul le responsable gère son association.

---

## 6. Sécurité

- PDO avec **requêtes préparées** (émulation désactivée) → protection contre l'injection SQL
- `password_hash()` / `password_verify()` (bcrypt) + rehash automatique
- **Sessions sécurisées** : cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS,
  mode strict, régénération de l'identifiant à la connexion, expiration après 2 h d'inactivité
- **Protection CSRF** sur **toutes** les requêtes POST (vérifiée dans le routeur)
- Limitation des tentatives de connexion (5 essais → blocage 5 minutes)
- Vérification des rôles par middleware + contrôle de propriété dans les contrôleurs
- **Validation côté serveur** systématique (la validation JavaScript n'est qu'un confort)
- Échappement HTML de toutes les sorties avec `htmlspecialchars()` (fonction `e()`)
- **Envoi d'images** : taille max. 3 Mo, type MIME réel vérifié avec `finfo`, contenu
  vérifié avec `getimagesize()`, formats JPG / PNG / WEBP, **noms aléatoires**
  (`bin2hex(random_bytes(16))`), exécution de scripts interdite dans `uploads/`
- Dossiers `app/`, `config/`, `database/` inaccessibles depuis le navigateur
- Jeton de réinitialisation de mot de passe stocké uniquement sous forme d'empreinte SHA-256,
  valable 1 heure, à usage unique
- Redirections internes uniquement (pas de redirection ouverte)
- Aucune donnée bancaire collectée

---

## 7. Principales routes

| URL | Description |
|---|---|
| `/` ou `/accueil` | Page d'accueil |
| `/connexion`, `/inscription`, `/mot-de-passe-oublie` | Authentification |
| `/citoyen/tableau-de-bord` | Tableau de bord citoyen |
| `/citoyen/reclamations`, `/citoyen/reclamations/{id}` | Mes réclamations, détail |
| `/citoyen/signaler` | Signaler un problème |
| `/parcs`, `/parcs/signaler`, `/parcs/signalements/{id}` | Parcs et jardins |
| `/evenements`, `/evenements/{id}` | Événements |
| `/reservations` | Mes réservations |
| `/associations`, `/associations/{id}`, `/associations/inscription`, `/associations/mon-espace` | Associations |
| `/donations`, `/donations/{id}`, `/donations/creer` | Campagnes de dons |
| `/recyclage`, `/recyclage/signaler`, `/recyclage/campagnes`, `/recyclage/points-de-collecte` | Déchets et recyclage |
| `/agent/tableau-de-bord`, `/agent/reclamations`, `/agent/interventions`, `/agent/parcs`, `/agent/dechets`, `/agent/campagnes`, `/agent/reponses` | Espace agent |
| `/administrateur/tableau-de-bord`, `/administrateur/utilisateurs`, `/administrateur/reclamations`, `/administrateur/categories`, `/administrateur/equipes`, `/administrateur/evenements`, `/administrateur/reservations`, `/administrateur/associations`, `/administrateur/donations`, `/administrateur/dechets`, `/administrateur/recyclage`, `/administrateur/rapports`, `/administrateur/parametres` | Espace administrateur |
| `/profil`, `/notifications` | Communs à tous les rôles |

La liste complète se trouve dans `app/routes.php`.

---

## 8. Limitations connues

Ces points sont volontairement limités dans cette première version :

- **E-mails** : aucun serveur d'envoi n'est configuré sous XAMPP. La réinitialisation du
  mot de passe génère un vrai lien sécurisé, **affiché à l'écran en mode développement
  uniquement**. En production, il faut brancher un envoi d'e-mail (ex. PHPMailer + SMTP)
  dans `AuthController::forgot()`. Les notifications sont internes à la plateforme.
- **Dons** : enregistrés comme **promesses de dons** ; aucun paiement en ligne. Le
  responsable de l'association marque une promesse comme « Reçu » ou « Annulé ».
- **Cartes** : nécessitent une connexion Internet (tuiles OpenStreetMap). La position sur
  la carte est facultative.
- **Avatars** : les profils utilisent des initiales (pas d'envoi de photo de profil).
- **Langue** : interface uniquement en français, sans module de traduction.

---

## Tests réalisés

- Analyse syntaxique de tous les fichiers PHP (`php -l`).
- Test de toutes les pages (114 vérifications) pour un visiteur et chaque rôle,
  sous serveur PHP intégré **et** sous Apache (`/FixMyCity/`, `.htaccess`).
- 80 tests fonctionnels des formulaires : inscription, CSRF, upload (y compris faux
  fichier image rejeté), cycle complet d'une réclamation, droits des agents, réservations
  (capacité, doublons, **requêtes simultanées sans surréservation**), associations et dons,
  parcs, déchets, campagnes, administration, mot de passe, notifications.
- Vérification de l'interface sur ordinateur et smartphone (375 px).
