-- ============================================================================
--  FixMyCity — Plateforme intelligente de gestion des réclamations municipales
--  Script de création de la base de données (MySQL 5.7+ / MariaDB 10.3+)
--  Moteur InnoDB, encodage utf8mb4.
--
--  Import : phpMyAdmin > Importer > fixmycity.sql
--  (le script crée la base « fixmycity » si elle n'existe pas)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE DATABASE IF NOT EXISTS `fixmycity`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `fixmycity`;

DROP TABLE IF EXISTS `ai_messages`, `activity_logs`, `settings`, `recycling_participants`, `recycling_campaigns`,
  `recycling_points`, `waste_reports`, `waste_categories`, `donations`, `campaign_updates`,
  `donation_campaigns`, `association_activities`, `associations`, `event_reservations`, `events`,
  `intervention_updates`, `park_interventions`, `intervention_teams`, `notifications`,
  `responses`, `complaint_history`, `complaints`, `categories`, `users`, `departments`;

-- ----------------------------------------------------------------------------
-- 1. Services municipaux
-- ----------------------------------------------------------------------------
CREATE TABLE `departments` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `email`       VARCHAR(150) NULL,
  `phone`       VARCHAR(30) NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Utilisateurs (citoyens, agents, administrateurs)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`        VARCHAR(120) NOT NULL,
  `email`            VARCHAR(150) NOT NULL,
  `phone`            VARCHAR(30) NULL,
  `address`          VARCHAR(255) NULL,
  `password_hash`    VARCHAR(255) NOT NULL,
  `role`             ENUM('citizen','agent','admin') NOT NULL DEFAULT 'citizen',
  `department_id`    INT UNSIGNED NULL,
  `is_active`        TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at`    DATETIME NULL,
  `reset_token_hash` CHAR(64) NULL,
  `reset_expires_at` DATETIME NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_reset` (`reset_token_hash`),
  CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Catégories de réclamations
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `description`   VARCHAR(255) NULL,
  `icon`          VARCHAR(40) NOT NULL DEFAULT 'flag',
  `color`         CHAR(7) NOT NULL DEFAULT '#20A875',
  `department_id` INT UNSIGNED NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`),
  CONSTRAINT `fk_categories_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Réclamations citoyennes
-- ----------------------------------------------------------------------------
CREATE TABLE `complaints` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`     VARCHAR(20) NOT NULL,
  `user_id`       INT UNSIGNED NOT NULL,
  `category_id`   INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NULL,
  `agent_id`      INT UNSIGNED NULL,
  `title`         VARCHAR(150) NOT NULL,
  `description`   TEXT NOT NULL,
  `photo`         VARCHAR(255) NULL,
  `location`      VARCHAR(255) NOT NULL,
  `latitude`      DECIMAL(10,7) NULL,
  `longitude`     DECIMAL(10,7) NULL,
  `status`        ENUM('pending','analysis','accepted','in_progress','resolved','rejected') NOT NULL DEFAULT 'pending',
  `priority`      ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `resolved_at`   DATETIME NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaints_reference` (`reference`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_created` (`created_at`),
  KEY `idx_complaints_user` (`user_id`),
  CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique des changements de statut
CREATE TABLE `complaint_history` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `user_id`      INT UNSIGNED NULL,
  `old_status`   VARCHAR(30) NULL,
  `new_status`   VARCHAR(30) NOT NULL,
  `note`         VARCHAR(255) NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_complaint` (`complaint_id`),
  CONSTRAINT `fk_history_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Réponses des agents
-- ----------------------------------------------------------------------------
CREATE TABLE `responses` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id` INT UNSIGNED NOT NULL,
  `user_id`      INT UNSIGNED NULL,
  `message`      TEXT NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_responses_complaint` (`complaint_id`),
  CONSTRAINT `fk_responses_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_responses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `type`       VARCHAR(20) NOT NULL DEFAULT 'info',
  `title`      VARCHAR(150) NOT NULL,
  `message`    VARCHAR(500) NOT NULL,
  `link`       VARCHAR(255) NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7-9. Parcs, jardins et interventions
-- ----------------------------------------------------------------------------
CREATE TABLE `intervention_teams` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `specialty`     VARCHAR(120) NOT NULL,
  `leader_id`     INT UNSIGNED NULL,
  `members_count` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `phone`         VARCHAR(30) NULL,
  `description`   TEXT NULL,
  `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teams_name` (`name`),
  CONSTRAINT `fk_teams_leader` FOREIGN KEY (`leader_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `park_interventions` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`      VARCHAR(20) NOT NULL,
  `user_id`        INT UNSIGNED NOT NULL,
  `team_id`        INT UNSIGNED NULL,
  `agent_id`       INT UNSIGNED NULL,
  `issue_type`     ENUM('damaged_tree','damaged_plants','broken_bench','irrigation','playground','cleanliness','garden_degradation','other') NOT NULL,
  `title`          VARCHAR(150) NOT NULL,
  `description`    TEXT NOT NULL,
  `park_name`      VARCHAR(150) NOT NULL,
  `location`       VARCHAR(255) NOT NULL,
  `latitude`       DECIMAL(10,7) NULL,
  `longitude`      DECIMAL(10,7) NULL,
  `photo`          VARCHAR(255) NULL,
  `after_photo`    VARCHAR(255) NULL,
  `status`         ENUM('pending','validated','scheduled','in_progress','completed','rejected') NOT NULL DEFAULT 'pending',
  `scheduled_date` DATE NULL,
  `report`         TEXT NULL,
  `completed_at`   DATETIME NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_park_reference` (`reference`),
  KEY `idx_park_status` (`status`),
  KEY `idx_park_scheduled` (`scheduled_date`),
  CONSTRAINT `fk_park_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_park_team` FOREIGN KEY (`team_id`) REFERENCES `intervention_teams` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_park_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `intervention_updates` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `intervention_id` INT UNSIGNED NOT NULL,
  `user_id`         INT UNSIGNED NULL,
  `status`          VARCHAR(30) NOT NULL,
  `note`            TEXT NULL,
  `photo`           VARCHAR(255) NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_updates_intervention` (`intervention_id`),
  CONSTRAINT `fk_updates_intervention` FOREIGN KEY (`intervention_id`) REFERENCES `park_interventions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Associations (avant les événements qui peuvent y faire référence)
-- ----------------------------------------------------------------------------
CREATE TABLE `associations` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED NOT NULL,
  `name`             VARCHAR(150) NOT NULL,
  `logo`             VARCHAR(255) NULL,
  `description`      TEXT NOT NULL,
  `domain`           VARCHAR(100) NOT NULL,
  `address`          VARCHAR(255) NOT NULL,
  `phone`            VARCHAR(30) NOT NULL,
  `email`            VARCHAR(150) NOT NULL,
  `founded_date`     DATE NULL,
  `status`           ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(255) NULL,
  `validated_at`     DATETIME NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_associations_name` (`name`),
  UNIQUE KEY `uq_associations_user` (`user_id`),
  KEY `idx_associations_status` (`status`),
  CONSTRAINT `fk_associations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `association_activities` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `association_id` INT UNSIGNED NOT NULL,
  `title`          VARCHAR(150) NOT NULL,
  `description`    TEXT NOT NULL,
  `activity_date`  DATE NULL,
  `location`       VARCHAR(255) NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activities_association` (`association_id`),
  CONSTRAINT `fk_activities_association` FOREIGN KEY (`association_id`) REFERENCES `associations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10-11. Événements et réservations
-- ----------------------------------------------------------------------------
CREATE TABLE `events` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`             VARCHAR(150) NOT NULL,
  `description`       TEXT NOT NULL,
  `image`             VARCHAR(255) NULL,
  `category`          ENUM('festival','sport','culture','environment','awareness','association') NOT NULL,
  `event_date`        DATE NOT NULL,
  `event_time`        TIME NOT NULL,
  `end_time`          TIME NULL,
  `location`          VARCHAR(255) NOT NULL,
  `capacity`          INT UNSIGNED NOT NULL,
  `available_seats`   INT UNSIGNED NOT NULL,
  `organizer`         VARCHAR(150) NOT NULL,
  `association_id`    INT UNSIGNED NULL,
  `created_by`        INT UNSIGNED NULL,
  `requires_approval` TINYINT(1) NOT NULL DEFAULT 0,
  `status`            ENUM('draft','published','cancelled','completed') NOT NULL DEFAULT 'published',
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_date` (`event_date`),
  KEY `idx_events_status` (`status`),
  CONSTRAINT `chk_events_seats` CHECK (`available_seats` <= `capacity`),
  CONSTRAINT `fk_events_association` FOREIGN KEY (`association_id`) REFERENCES `associations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_events_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `event_reservations` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id`   INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `seats`      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `status`     ENUM('pending','confirmed','rejected','cancelled') NOT NULL DEFAULT 'confirmed',
  `note`       VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reservation_event_user` (`event_id`, `user_id`),
  KEY `idx_reservations_status` (`status`),
  CONSTRAINT `chk_reservations_seats` CHECK (`seats` BETWEEN 1 AND 10),
  CONSTRAINT `fk_reservations_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reservations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13-14. Campagnes de dons et donations (promesses de dons, aucune donnée bancaire)
-- ----------------------------------------------------------------------------
CREATE TABLE `donation_campaigns` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `association_id`   INT UNSIGNED NOT NULL,
  `title`            VARCHAR(150) NOT NULL,
  `description`      TEXT NOT NULL,
  `image`            VARCHAR(255) NULL,
  `goal_amount`      DECIMAL(12,2) NOT NULL,
  `collected_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `start_date`       DATE NOT NULL,
  `end_date`         DATE NOT NULL,
  `status`           ENUM('draft','active','completed','cancelled') NOT NULL DEFAULT 'active',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_campaigns_status` (`status`),
  CONSTRAINT `chk_campaigns_dates` CHECK (`end_date` >= `start_date`),
  CONSTRAINT `chk_campaigns_goal` CHECK (`goal_amount` > 0),
  CONSTRAINT `fk_campaigns_association` FOREIGN KEY (`association_id`) REFERENCES `associations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `campaign_updates` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` INT UNSIGNED NOT NULL,
  `title`       VARCHAR(150) NOT NULL,
  `message`     TEXT NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_campaign_updates_campaign` (`campaign_id`),
  CONSTRAINT `fk_campaign_updates_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `donation_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `donations` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id`  INT UNSIGNED NOT NULL,
  `user_id`      INT UNSIGNED NULL,
  `amount`       DECIMAL(10,2) NOT NULL,
  `message`      VARCHAR(255) NULL,
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `status`       ENUM('pledged','confirmed','cancelled') NOT NULL DEFAULT 'pledged',
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_donations_campaign` (`campaign_id`),
  KEY `idx_donations_user` (`user_id`),
  CONSTRAINT `chk_donations_amount` CHECK (`amount` > 0),
  CONSTRAINT `fk_donations_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `donation_campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_donations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15-19. Déchets et recyclage
-- ----------------------------------------------------------------------------
CREATE TABLE `waste_categories` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100) NOT NULL,
  `description`   TEXT NOT NULL,
  `items`         TEXT NOT NULL COMMENT 'Déchets concernés, séparés par des virgules',
  `instructions`  TEXT NOT NULL COMMENT 'Consignes de tri, une par ligne',
  `bin_label`     VARCHAR(80) NOT NULL,
  `color`         CHAR(7) NOT NULL DEFAULT '#20A875',
  `icon`          VARCHAR(40) NOT NULL DEFAULT 'recycle',
  `is_recyclable` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order`    SMALLINT NOT NULL DEFAULT 0,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_waste_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `waste_reports` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`         VARCHAR(20) NOT NULL,
  `user_id`           INT UNSIGNED NOT NULL,
  `waste_category_id` INT UNSIGNED NULL,
  `report_type`       ENUM('illegal_dump','overflowing_bin','uncollected','street_pollution','green_space') NOT NULL,
  `description`       TEXT NOT NULL,
  `photo`             VARCHAR(255) NULL,
  `location`          VARCHAR(255) NOT NULL,
  `latitude`          DECIMAL(10,7) NULL,
  `longitude`         DECIMAL(10,7) NULL,
  `status`            ENUM('pending','in_progress','resolved','rejected') NOT NULL DEFAULT 'pending',
  `agent_id`          INT UNSIGNED NULL,
  `agent_note`        TEXT NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_waste_reference` (`reference`),
  KEY `idx_waste_status` (`status`),
  CONSTRAINT `fk_waste_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_waste_category` FOREIGN KEY (`waste_category_id`) REFERENCES `waste_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_waste_agent` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `recycling_points` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(150) NOT NULL,
  `address`        VARCHAR(255) NOT NULL,
  `accepted_types` VARCHAR(255) NOT NULL,
  `opening_hours`  VARCHAR(255) NOT NULL,
  `description`    TEXT NULL,
  `latitude`       DECIMAL(10,7) NULL,
  `longitude`      DECIMAL(10,7) NULL,
  `is_active`      TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `recycling_campaigns` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(150) NOT NULL,
  `description`      TEXT NOT NULL,
  `campaign_date`    DATE NOT NULL,
  `start_time`       TIME NOT NULL,
  `end_time`         TIME NULL,
  `location`         VARCHAR(255) NOT NULL,
  `max_participants` INT UNSIGNED NULL,
  `created_by`       INT UNSIGNED NULL,
  `status`           ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_recycling_date` (`campaign_date`),
  CONSTRAINT `fk_recycling_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `recycling_participants` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` INT UNSIGNED NOT NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_participant` (`campaign_id`, `user_id`),
  CONSTRAINT `fk_participants_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `recycling_campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_participants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tables techniques : journal d'activité et paramètres
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NULL,
  `action`     VARCHAR(100) NOT NULL,
  `details`    VARCHAR(500) NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `setting_key`   VARCHAR(100) NOT NULL,
  `setting_value` TEXT NULL,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Assistant IA : conversations et analyses de photos
-- ----------------------------------------------------------------------------
CREATE TABLE `ai_messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `role`       ENUM('user','assistant') NOT NULL,
  `content`    TEXT NOT NULL,
  `photo`      VARCHAR(255) NULL,
  `analysis`   TEXT NULL COMMENT 'Analyse structurée (JSON) produite par l''assistant',
  `archived`   TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_user_conv` (`user_id`, `archived`, `id`),
  KEY `idx_ai_user_date` (`user_id`, `role`, `created_at`),
  CONSTRAINT `fk_ai_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
--  DONNÉES DE DÉMONSTRATION
--  Mots de passe (hashés avec password_hash / bcrypt) :
--    admin@fixmycity.local        -> Admin@2026
--    agent@fixmycity.local (etc.) -> Agent@2026
--    citoyen@fixmycity.local (etc.) -> Citoyen@2026
-- ============================================================================

INSERT INTO `departments` (`id`, `name`, `description`, `email`, `phone`) VALUES
(1, 'Voirie et travaux publics', 'Entretien des routes, trottoirs et signalisation.', 'voirie@fixmycity.local', '0522 00 10 01'),
(2, 'Éclairage public', 'Maintenance des lampadaires et de l’éclairage urbain.', 'eclairage@fixmycity.local', '0522 00 10 02'),
(3, 'Propreté et gestion des déchets', 'Collecte des déchets, nettoyage des rues et recyclage.', 'proprete@fixmycity.local', '0522 00 10 03'),
(4, 'Espaces verts', 'Parcs, jardins, arbres et aires de jeux.', 'espaces.verts@fixmycity.local', '0522 00 10 04'),
(5, 'Eau et assainissement', 'Réseau d’eau potable, égouts et évacuation des eaux pluviales.', 'eau@fixmycity.local', '0522 00 10 05'),
(6, 'Services techniques', 'Bâtiments et équipements publics.', 'technique@fixmycity.local', '0522 00 10 06');

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `address`, `password_hash`, `role`, `department_id`, `created_at`) VALUES
(1, 'Administrateur FixMyCity', 'admin@fixmycity.local', '0600000001', 'Hôtel de Ville, Boulevard Mohammed V', '$2y$10$ThZ.wPsCj.eE0v9DQqTWJewPtTRx.GUYATkiCkWbYmn2MWE62t7OC', 'admin', NULL, NOW() - INTERVAL 120 DAY),
(2, 'Karim Benali', 'agent@fixmycity.local', '0600000002', 'Service Voirie', '$2y$10$QlIsbY2JDqaIRtEH5FTFIOlpcFZCsfUYD7VDFJ9vJPjo7YiA2zeCW', 'agent', 1, NOW() - INTERVAL 110 DAY),
(3, 'Salma Idrissi', 'agent.verts@fixmycity.local', '0600000003', 'Service Espaces verts', '$2y$10$QlIsbY2JDqaIRtEH5FTFIOlpcFZCsfUYD7VDFJ9vJPjo7YiA2zeCW', 'agent', 4, NOW() - INTERVAL 105 DAY),
(4, 'Youssef Amrani', 'agent.proprete@fixmycity.local', '0600000004', 'Service Propreté', '$2y$10$QlIsbY2JDqaIRtEH5FTFIOlpcFZCsfUYD7VDFJ9vJPjo7YiA2zeCW', 'agent', 3, NOW() - INTERVAL 100 DAY),
(5, 'Amina El Fassi', 'citoyen@fixmycity.local', '0611223344', '15 rue des Orangers, Maârif', '$2y$10$t9unJpmp/ehDWcNad89qn.v8gmhsZlRHwwvot47T/.1W9IaYg4Bm6', 'citizen', NULL, NOW() - INTERVAL 90 DAY),
(6, 'Omar Tazi', 'omar.tazi@fixmycity.local', '0622334455', '8 avenue des Palmiers, Anfa', '$2y$10$t9unJpmp/ehDWcNad89qn.v8gmhsZlRHwwvot47T/.1W9IaYg4Bm6', 'citizen', NULL, NOW() - INTERVAL 80 DAY),
(7, 'Leila Bennani', 'leila.bennani@fixmycity.local', '0633445566', '22 rue Ibn Battouta, Gauthier', '$2y$10$t9unJpmp/ehDWcNad89qn.v8gmhsZlRHwwvot47T/.1W9IaYg4Bm6', 'citizen', NULL, NOW() - INTERVAL 45 DAY),
(8, 'Hassan Chraibi', 'hassan.chraibi@fixmycity.local', '0644556677', '3 boulevard Zerktouni, Racine', '$2y$10$t9unJpmp/ehDWcNad89qn.v8gmhsZlRHwwvot47T/.1W9IaYg4Bm6', 'citizen', NULL, NOW() - INTERVAL 30 DAY);

INSERT INTO `categories` (`id`, `name`, `description`, `icon`, `color`, `department_id`) VALUES
(1, 'Voirie et trottoirs', 'Nids-de-poule, trottoirs abîmés, signalisation.', 'road', '#F59E0B', 1),
(2, 'Éclairage public', 'Lampadaires en panne ou endommagés.', 'lightbulb', '#EAB308', 2),
(3, 'Propreté', 'Rues sales, tags, encombrants.', 'sparkles', '#06B6D4', 3),
(4, 'Infrastructure publique', 'Bâtiments, mobilier urbain, équipements publics.', 'building', '#6366F1', 6),
(5, 'Eau et assainissement', 'Fuites, égouts bouchés, inondations.', 'droplet', '#3B82F6', 5),
(6, 'Espaces verts', 'Arbres, pelouses et plantations publiques.', 'leaf', '#20A875', 4),
(7, 'Déchets', 'Collecte, conteneurs, dépôts sauvages.', 'trash', '#EF4444', 3),
(8, 'Autres', 'Tout autre problème dans l’espace public.', 'more', '#64748B', NULL);

INSERT INTO `complaints` (`id`, `reference`, `user_id`, `category_id`, `department_id`, `agent_id`, `title`, `description`, `location`, `latitude`, `longitude`, `status`, `priority`, `resolved_at`, `created_at`) VALUES
(1, 'REC-2026-00001', 5, 1, 1, 2, 'Nid-de-poule dangereux devant l’école', 'Un grand nid-de-poule s’est formé devant l’entrée de l’école primaire. Plusieurs scooters ont failli chuter ce matin.', 'Rue des Écoles, Maârif', 33.5850000, -7.6320000, 'in_progress', 'high', NULL, NOW() - INTERVAL 12 DAY),
(2, 'REC-2026-00002', 5, 2, 2, NULL, 'Lampadaires éteints sur tout le boulevard', 'Depuis une semaine, les lampadaires entre le carrefour et la pharmacie restent éteints la nuit.', 'Boulevard Bir Anzarane', 33.5790000, -7.6390000, 'analysis', 'normal', NULL, NOW() - INTERVAL 6 DAY),
(3, 'REC-2026-00003', 5, 5, 5, NULL, 'Bouche d’égout bouchée', 'Après chaque pluie, l’eau stagne et déborde sur le trottoir à cause d’une bouche d’égout obstruée.', 'Angle rue Ibn Sina et rue Al Moutanabbi', 33.5880000, -7.6250000, 'pending', 'normal', NULL, NOW() - INTERVAL 2 DAY),
(4, 'REC-2026-00004', 6, 1, 1, 2, 'Trottoir effondré', 'Une partie du trottoir s’est effondrée près de l’arrêt de bus, obligeant les piétons à marcher sur la route.', 'Avenue Hassan II, arrêt Centre', 33.5920000, -7.6180000, 'resolved', 'high', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 25 DAY),
(5, 'REC-2026-00005', 6, 3, 3, 4, 'Tags sur la façade de la bibliothèque', 'La façade de la bibliothèque municipale a été recouverte de tags durant le week-end.', 'Bibliothèque municipale, place des Nations', 33.5960000, -7.6150000, 'accepted', 'low', NULL, NOW() - INTERVAL 9 DAY),
(6, 'REC-2026-00006', 8, 4, 6, NULL, 'Abribus vitre brisée', 'La vitre de l’abribus est brisée, des éclats de verre sont au sol.', 'Boulevard Zerktouni, arrêt Racine', 33.5890000, -7.6330000, 'pending', 'urgent', NULL, NOW() - INTERVAL 1 DAY),
(7, 'REC-2026-00007', 8, 7, 3, 4, 'Conteneur non vidé depuis 10 jours', 'Le conteneur à ordures du quartier n’a pas été vidé, les odeurs sont insupportables.', 'Rue Abou Bakr Seddik', 33.5810000, -7.6280000, 'resolved', 'high', NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 15 DAY),
(8, 'REC-2026-00008', 7, 1, 1, NULL, 'Panneau stop arraché', 'Le panneau stop au croisement a été arraché, c’est très dangereux.', 'Croisement rue Ibn Battouta / rue Jaber', 33.5900000, -7.6260000, 'rejected', 'normal', NULL, NOW() - INTERVAL 20 DAY);

INSERT INTO `complaint_history` (`complaint_id`, `user_id`, `old_status`, `new_status`, `note`, `created_at`) VALUES
(1, 5, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 12 DAY),
(1, 2, 'pending', 'accepted', NULL, NOW() - INTERVAL 10 DAY),
(1, 2, 'accepted', 'in_progress', 'Équipe de voirie mobilisée', NOW() - INTERVAL 7 DAY),
(2, 5, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 6 DAY),
(2, 2, 'pending', 'analysis', NULL, NOW() - INTERVAL 5 DAY),
(3, 5, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 2 DAY),
(4, 6, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 25 DAY),
(4, 2, 'pending', 'in_progress', NULL, NOW() - INTERVAL 20 DAY),
(4, 2, 'in_progress', 'resolved', 'Trottoir reconstruit', NOW() - INTERVAL 3 DAY),
(5, 6, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 9 DAY),
(5, 4, 'pending', 'accepted', NULL, NOW() - INTERVAL 7 DAY),
(6, 8, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 1 DAY),
(7, 8, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 15 DAY),
(7, 4, 'pending', 'resolved', 'Conteneur vidé et désinfecté', NOW() - INTERVAL 8 DAY),
(8, 7, NULL, 'pending', 'Réclamation créée', NOW() - INTERVAL 20 DAY),
(8, 2, 'pending', 'rejected', 'Doublon d’une réclamation déjà traitée', NOW() - INTERVAL 18 DAY);

INSERT INTO `responses` (`complaint_id`, `user_id`, `message`, `created_at`) VALUES
(1, 2, 'Bonjour, merci pour votre signalement. Une équipe de voirie interviendra cette semaine pour reboucher le nid-de-poule.', NOW() - INTERVAL 10 DAY),
(1, 2, 'Les travaux ont commencé ce matin. La zone est sécurisée par des barrières.', NOW() - INTERVAL 7 DAY),
(4, 2, 'Le trottoir a été entièrement reconstruit. Merci pour votre vigilance !', NOW() - INTERVAL 3 DAY),
(7, 4, 'Le conteneur a été vidé et désinfecté. La fréquence de collecte du quartier a été augmentée.', NOW() - INTERVAL 8 DAY),
(8, 2, 'Ce panneau a déjà été signalé et remplacé le jour même. Nous clôturons cette réclamation.', NOW() - INTERVAL 18 DAY);

INSERT INTO `intervention_teams` (`id`, `name`, `specialty`, `leader_id`, `members_count`, `phone`, `description`) VALUES
(1, 'Équipe Jardinage Nord', 'Entretien des parcs et plantations', 3, 6, '0522 00 20 01', 'Entretien courant des parcs du secteur nord.'),
(2, 'Équipe Arrosage et Irrigation', 'Réseaux d’arrosage', 3, 4, '0522 00 20 02', 'Réparation et réglage des systèmes d’arrosage automatique.'),
(3, 'Équipe Élagage', 'Arbres et sécurité', NULL, 5, '0522 00 20 03', 'Élagage, abattage et traitement des arbres.');

INSERT INTO `park_interventions` (`id`, `reference`, `user_id`, `team_id`, `agent_id`, `issue_type`, `title`, `description`, `park_name`, `location`, `latitude`, `longitude`, `status`, `scheduled_date`, `report`, `completed_at`, `created_at`) VALUES
(1, 'PAR-2026-00001', 5, 3, 3, 'damaged_tree', 'Branche cassée menaçant de tomber', 'Une grosse branche est fissurée au-dessus de l’allée principale, près des bancs.', 'Parc de la Ligue Arabe', 'Allée principale, côté boulevard', 33.5880000, -7.6240000, 'scheduled', CURDATE() + INTERVAL 2 DAY, NULL, NULL, NOW() - INTERVAL 5 DAY),
(2, 'PAR-2026-00002', 6, 2, 3, 'irrigation', 'Arroseur cassé, fuite d’eau importante', 'Un arroseur fuit en continu et inonde la pelouse.', 'Jardin Murdoch', 'Entrée sud', 33.5940000, -7.6290000, 'completed', CURDATE() - INTERVAL 4 DAY, 'Arroseur remplacé et circuit vérifié. Aucune autre fuite constatée.', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 10 DAY),
(3, 'PAR-2026-00003', 5, NULL, NULL, 'playground', 'Toboggan fissuré', 'Le toboggan de l’aire de jeux présente une fissure dangereuse pour les enfants.', 'Parc de la Ligue Arabe', 'Aire de jeux enfants', 33.5875000, -7.6235000, 'pending', NULL, NULL, NULL, NOW() - INTERVAL 1 DAY),
(4, 'PAR-2026-00004', 8, 1, 3, 'broken_bench', 'Deux bancs cassés', 'Deux bancs en bois sont cassés et inutilisables.', 'Square Gallieni', 'Près de la fontaine', 33.5960000, -7.6200000, 'in_progress', CURDATE(), NULL, NULL, NOW() - INTERVAL 7 DAY);

INSERT INTO `intervention_updates` (`intervention_id`, `user_id`, `status`, `note`, `created_at`) VALUES
(1, 5, 'pending', 'Signalement créé', NOW() - INTERVAL 5 DAY),
(1, 3, 'validated', 'Signalement vérifié sur place.', NOW() - INTERVAL 4 DAY),
(1, 3, 'scheduled', 'Intervention de l’équipe Élagage programmée.', NOW() - INTERVAL 3 DAY),
(2, 6, 'pending', 'Signalement créé', NOW() - INTERVAL 10 DAY),
(2, 3, 'scheduled', 'Équipe Arrosage programmée.', NOW() - INTERVAL 8 DAY),
(2, 3, 'completed', 'Arroseur remplacé et circuit vérifié.', NOW() - INTERVAL 4 DAY),
(3, 5, 'pending', 'Signalement créé', NOW() - INTERVAL 1 DAY),
(4, 8, 'pending', 'Signalement créé', NOW() - INTERVAL 7 DAY),
(4, 3, 'in_progress', 'Remplacement des lattes en cours.', NOW() - INTERVAL 1 DAY);

INSERT INTO `associations` (`id`, `user_id`, `name`, `description`, `domain`, `address`, `phone`, `email`, `founded_date`, `status`, `validated_at`, `created_at`) VALUES
(1, 6, 'Green Casa', 'Association environnementale qui organise des opérations de nettoyage, de plantation d’arbres et de sensibilisation au tri des déchets dans les quartiers.', 'Environnement', '12 rue des Lilas, Anfa', '0522 11 22 33', 'contact@greencasa.local', '2018-04-22', 'approved', NOW() - INTERVAL 70 DAY, NOW() - INTERVAL 75 DAY),
(2, 8, 'Solidarité Quartier', 'Aide alimentaire, soutien scolaire et accompagnement des personnes âgées isolées du quartier.', 'Solidarité', '5 rue de la Liberté, Racine', '0522 44 55 66', 'contact@solidarite-quartier.local', '2015-09-10', 'approved', NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 28 DAY),
(3, 7, 'Jeunes Talents', 'Ateliers artistiques et culturels pour les jeunes de 12 à 20 ans.', 'Culture et jeunesse', '40 boulevard d’Anfa', '0522 77 88 99', 'contact@jeunestalents.local', '2022-01-15', 'pending', NULL, NOW() - INTERVAL 3 DAY);

INSERT INTO `association_activities` (`association_id`, `title`, `description`, `activity_date`, `location`) VALUES
(1, 'Grande opération plage propre', 'Nettoyage de la plage avec plus de 150 bénévoles : 1,2 tonne de déchets collectés.', CURDATE() - INTERVAL 20 DAY, 'Plage Ain Diab'),
(1, 'Plantation de 80 arbres', 'Plantation d’arbres le long du boulevard avec les élèves du quartier.', CURDATE() + INTERVAL 12 DAY, 'Boulevard de la Corniche'),
(2, 'Distribution de paniers solidaires', 'Distribution de 200 paniers alimentaires aux familles du quartier.', CURDATE() - INTERVAL 5 DAY, 'Local de l’association');

INSERT INTO `events` (`id`, `title`, `description`, `category`, `event_date`, `event_time`, `end_time`, `location`, `capacity`, `available_seats`, `organizer`, `association_id`, `created_by`, `requires_approval`, `status`) VALUES
(1, 'Festival des quartiers', 'Musique, gastronomie locale et animations pour toute la famille. Un moment convivial pour célébrer la diversité de nos quartiers.', 'festival', CURDATE() + INTERVAL 14 DAY, '16:00:00', '23:00:00', 'Place des Nations Unies', 300, 296, 'Ville — Direction de la Culture', NULL, 1, 0, 'published'),
(2, 'Course solidaire 10 km', 'Course à pied ouverte à tous les niveaux. Les frais d’inscription sont reversés aux associations locales.', 'sport', CURDATE() + INTERVAL 21 DAY, '08:30:00', '12:00:00', 'Corniche, départ phare d’El Hank', 150, 147, 'Service des Sports', NULL, 1, 0, 'published'),
(3, 'Atelier compostage domestique', 'Apprenez à transformer vos déchets organiques en compost pour votre jardin ou votre balcon.', 'environment', CURDATE() + INTERVAL 7 DAY, '10:00:00', '12:00:00', 'Jardin Murdoch, pavillon pédagogique', 25, 23, 'Green Casa', 1, 1, 1, 'published'),
(4, 'Atelier de calligraphie', 'Initiation à la calligraphie arabe et latine, matériel fourni.', 'culture', CURDATE() + INTERVAL 10 DAY, '14:00:00', '17:00:00', 'Maison des jeunes, Maârif', 20, 20, 'Direction de la Culture', NULL, 1, 0, 'published'),
(5, 'Campagne de sensibilisation : sécurité routière', 'Stands et démonstrations pour sensibiliser parents et enfants à la sécurité routière.', 'awareness', CURDATE() + INTERVAL 30 DAY, '09:00:00', '13:00:00', 'Parvis de l’Hôtel de Ville', 100, 100, 'Police municipale', NULL, 1, 0, 'published'),
(6, 'Journée de l’environnement', 'Nettoyage collectif et plantation d’arbres dans les parcs municipaux.', 'environment', CURDATE() - INTERVAL 15 DAY, '09:00:00', '13:00:00', 'Parc de la Ligue Arabe', 80, 76, 'Green Casa', 1, 1, 0, 'completed');

INSERT INTO `event_reservations` (`event_id`, `user_id`, `seats`, `status`, `created_at`) VALUES
(1, 5, 2, 'confirmed', NOW() - INTERVAL 3 DAY),
(1, 6, 2, 'confirmed', NOW() - INTERVAL 2 DAY),
(2, 5, 1, 'confirmed', NOW() - INTERVAL 4 DAY),
(2, 8, 2, 'confirmed', NOW() - INTERVAL 1 DAY),
(3, 5, 1, 'pending', NOW() - INTERVAL 1 DAY),
(3, 7, 1, 'confirmed', NOW() - INTERVAL 2 DAY),
(6, 5, 2, 'confirmed', NOW() - INTERVAL 25 DAY),
(6, 8, 2, 'confirmed', NOW() - INTERVAL 22 DAY);

INSERT INTO `donation_campaigns` (`id`, `association_id`, `title`, `description`, `goal_amount`, `collected_amount`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 1, '1 000 arbres pour notre ville', 'Financement de l’achat et de la plantation de 1 000 jeunes arbres dans les quartiers les moins végétalisés.', 50000.00, 1950.00, CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 40 DAY, 'active', NOW() - INTERVAL 20 DAY),
(2, 2, 'Fournitures scolaires pour la rentrée', 'Achat de cartables et de fournitures pour 300 enfants de familles modestes.', 30000.00, 1100.00, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 25 DAY, 'active', NOW() - INTERVAL 10 DAY),
(3, 1, 'Bacs de tri pour les écoles', 'Installation de bacs de tri sélectif dans 15 écoles primaires.', 12000.00, 12000.00, CURDATE() - INTERVAL 90 DAY, CURDATE() - INTERVAL 30 DAY, 'completed', NOW() - INTERVAL 90 DAY);

INSERT INTO `campaign_updates` (`campaign_id`, `title`, `message`, `created_at`) VALUES
(1, 'Premiers arbres commandés', 'Grâce à vos premières contributions, 40 arbres ont déjà été commandés auprès de la pépinière municipale.', NOW() - INTERVAL 6 DAY),
(3, 'Objectif atteint !', 'Les 15 écoles sont désormais équipées. Merci à tous les donateurs !', NOW() - INTERVAL 28 DAY);

INSERT INTO `donations` (`campaign_id`, `user_id`, `amount`, `message`, `is_anonymous`, `status`, `created_at`) VALUES
(1, 5, 500.00, 'Bravo pour cette belle initiative !', 0, 'confirmed', NOW() - INTERVAL 15 DAY),
(1, 7, 250.00, NULL, 1, 'pledged', NOW() - INTERVAL 8 DAY),
(1, 8, 1200.00, 'Pour les générations futures.', 0, 'pledged', NOW() - INTERVAL 3 DAY),
(2, 5, 300.00, NULL, 0, 'pledged', NOW() - INTERVAL 5 DAY),
(2, 6, 800.00, 'Bonne rentrée aux enfants !', 0, 'confirmed', NOW() - INTERVAL 4 DAY),
(3, 5, 2000.00, NULL, 0, 'confirmed', NOW() - INTERVAL 70 DAY),
(3, 6, 10000.00, NULL, 0, 'confirmed', NOW() - INTERVAL 60 DAY);

INSERT INTO `waste_categories` (`id`, `name`, `description`, `items`, `instructions`, `bin_label`, `color`, `icon`, `is_recyclable`, `sort_order`) VALUES
(1, 'Plastique', 'Les emballages en plastique se recyclent pour fabriquer de nouvelles bouteilles, des fibres textiles ou du mobilier urbain.', 'Bouteilles, flacons de produits ménagers, bidons, pots de yaourt, films plastiques', 'Videz bien les emballages.\nInutile de les laver.\nLaissez les bouchons sur les bouteilles.\nNe les imbriquez pas les uns dans les autres.', 'Bac jaune', '#F2B705', 'package', 1, 1),
(2, 'Papier et carton', 'Le papier peut être recyclé jusqu’à 5 fois pour produire du papier journal, des cartons ou du papier toilette.', 'Journaux, magazines, enveloppes, cartons d’emballage, boîtes de céréales, briques de lait', 'Aplatissez les cartons.\nRetirez les films plastiques.\nLes papiers souillés (essuie-tout, mouchoirs) vont aux ordures ménagères.', 'Bac bleu', '#2F80ED', 'file', 1, 2),
(3, 'Verre', 'Le verre se recycle à l’infini sans perdre ses qualités.', 'Bouteilles, bocaux, pots de confiture, flacons de parfum', 'Retirez bouchons et couvercles.\nNe déposez ni vaisselle, ni miroirs, ni ampoules.\nDéposez le verre dans les colonnes prévues.', 'Colonne verte', '#20A875', 'droplet', 1, 3),
(4, 'Métal', 'L’acier et l’aluminium se recyclent indéfiniment et économisent beaucoup d’énergie.', 'Canettes, boîtes de conserve, aérosols vides, barquettes en aluminium, capsules', 'Videz bien les boîtes.\nLes aérosols doivent être complètement vides.\nLes gros objets métalliques vont en déchetterie.', 'Bac jaune', '#8395A7', 'tool', 1, 4),
(5, 'Déchets organiques', 'Les déchets organiques se transforment en compost, un engrais naturel pour les sols.', 'Épluchures, restes de repas, marc de café, sachets de thé, coquilles d’œufs, feuilles mortes', 'Utilisez un composteur ou le bac marron.\nÉvitez la viande et le poisson dans un composteur domestique.\nPas de sacs plastiques.', 'Bac marron', '#8B5E34', 'leaf', 1, 5),
(6, 'Déchets non recyclables', 'Certains déchets ne peuvent pas être recyclés et doivent être jetés avec les ordures ménagères.', 'Couches, mouchoirs, vaisselle cassée, emballages souillés, mégots', 'Utilisez des sacs fermés.\nLes déchets dangereux (piles, peintures, médicaments) vont en point de collecte spécialisé.', 'Bac gris', '#475569', 'trash', 0, 6);

INSERT INTO `waste_reports` (`reference`, `user_id`, `waste_category_id`, `report_type`, `description`, `location`, `latitude`, `longitude`, `status`, `agent_id`, `agent_note`, `created_at`) VALUES
('DEC-2026-00001', 5, NULL, 'illegal_dump', 'Dépôt sauvage de gravats et de vieux meubles sur le terrain vague.', 'Terrain vague, rue Al Farabi', 33.5830000, -7.6350000, 'in_progress', 4, 'Camion d’enlèvement programmé jeudi.', NOW() - INTERVAL 4 DAY),
('DEC-2026-00002', 6, 1, 'overflowing_bin', 'Les bacs jaunes débordent depuis plusieurs jours.', 'Résidence Les Jardins, avenue des Palmiers', 33.5950000, -7.6400000, 'resolved', 4, 'Bacs vidés. Un bac supplémentaire a été installé.', NOW() - INTERVAL 11 DAY),
('DEC-2026-00003', 8, NULL, 'green_space', 'Beaucoup de bouteilles et sacs plastiques sur la pelouse après le week-end.', 'Parc de la Ligue Arabe, pelouse centrale', 33.5878000, -7.6238000, 'pending', NULL, NULL, NOW() - INTERVAL 1 DAY);

INSERT INTO `recycling_points` (`name`, `address`, `accepted_types`, `opening_hours`, `description`, `latitude`, `longitude`) VALUES
('Déchetterie municipale Nord', 'Zone industrielle, route côtière', 'Encombrants, gravats, déchets verts, métal, électroménager', 'Lun–Sam : 8h00–18h00', 'Grande déchetterie pour les déchets volumineux et spéciaux.', 33.6050000, -7.5800000),
('Point tri Maârif', 'Place du marché, Maârif', 'Plastique, papier et carton, verre, métal', '7j/7 : 24h/24', 'Colonnes de tri sélectif en libre accès.', 33.5855000, -7.6330000),
('Point tri Anfa', 'Boulevard d’Anfa, face au parc', 'Plastique, papier et carton, verre', '7j/7 : 24h/24', 'Colonnes enterrées de tri sélectif.', 33.5930000, -7.6420000),
('Collecte piles et ampoules — Hôtel de Ville', 'Hall de l’Hôtel de Ville', 'Piles, ampoules, petits appareils électroniques', 'Lun–Ven : 8h30–16h30', 'Bornes de collecte des déchets dangereux de petite taille.', 33.5960000, -7.6160000),
('Plateforme de compostage', 'Jardin Murdoch, entrée est', 'Déchets organiques, déchets verts', 'Mar–Dim : 9h00–17h00', 'Composteurs collectifs gérés avec l’association Green Casa.', 33.5945000, -7.6280000);

INSERT INTO `recycling_campaigns` (`id`, `title`, `description`, `campaign_date`, `start_time`, `end_time`, `location`, `max_participants`, `created_by`, `status`) VALUES
(1, 'Collecte de déchets électroniques', 'Apportez vos vieux téléphones, ordinateurs et petits appareils pour un recyclage responsable.', CURDATE() + INTERVAL 9 DAY, '09:00:00', '16:00:00', 'Parvis de l’Hôtel de Ville', NULL, 4, 'upcoming'),
(2, 'Nettoyage du littoral', 'Grande opération de ramassage des déchets sur la plage, gants et sacs fournis.', CURDATE() + INTERVAL 16 DAY, '08:00:00', '12:00:00', 'Plage Ain Diab', 120, 4, 'upcoming'),
(3, 'Atelier tri sélectif en famille', 'Jeux et animations pour apprendre le tri aux enfants.', CURDATE() - INTERVAL 10 DAY, '14:00:00', '17:00:00', 'Jardin Murdoch', 40, 4, 'completed');

INSERT INTO `recycling_participants` (`campaign_id`, `user_id`) VALUES
(1, 6), (2, 5), (2, 8), (3, 5), (3, 7);

INSERT INTO `notifications` (`user_id`, `type`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(5, 'info', 'Réclamation en cours de traitement', 'Votre réclamation REC-2026-00001 est maintenant « En cours de traitement ».', '/citoyen/reclamations/1', 0, NOW() - INTERVAL 7 DAY),
(5, 'success', 'Nouvelle réponse', 'Un agent a répondu à votre réclamation REC-2026-00001.', '/citoyen/reclamations/1', 0, NOW() - INTERVAL 7 DAY),
(5, 'info', 'Réclamation en cours d’analyse', 'Votre réclamation REC-2026-00002 est maintenant « En cours d’analyse ».', '/citoyen/reclamations/2', 1, NOW() - INTERVAL 5 DAY),
(6, 'success', 'Réclamation résolue', 'Votre réclamation REC-2026-00004 a été résolue.', '/citoyen/reclamations/4', 0, NOW() - INTERVAL 3 DAY),
(6, 'success', 'Association validée', 'Votre association « Green Casa » a été validée.', '/associations/mon-espace', 1, NOW() - INTERVAL 70 DAY),
(2, 'info', 'Nouvelle réclamation', 'Une nouvelle réclamation REC-2026-00003 a été déposée.', '/agent/reclamations/3', 0, NOW() - INTERVAL 2 DAY),
(1, 'warning', 'Association à valider', 'L’association « Jeunes Talents » attend votre validation.', '/administrateur/associations', 0, NOW() - INTERVAL 3 DAY);

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('contact_email', 'contact@fixmycity.local'),
('contact_phone', '0522 00 00 00'),
('contact_address', 'Hôtel de Ville, Boulevard Mohammed V'),
('about_text', 'FixMyCity rapproche les citoyens, les associations et les services municipaux pour une ville plus propre, plus sûre et plus solidaire.'),
('facebook_url', '#'),
('instagram_url', '#'),
('twitter_url', '#'),
('linkedin_url', '#');

INSERT INTO `activity_logs` (`user_id`, `action`, `details`, `created_at`) VALUES
(1, 'Installation', 'Base de données FixMyCity initialisée avec des données de démonstration.', NOW() - INTERVAL 120 DAY),
(2, 'Réclamation résolue', 'REC-2026-00004 marquée comme résolue.', NOW() - INTERVAL 3 DAY),
(1, 'Association validée', 'Solidarité Quartier', NOW() - INTERVAL 25 DAY);
