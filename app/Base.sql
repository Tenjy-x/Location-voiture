-- Script de création de la base de données : Gestion de flotte (réservation de véhicules)
-- SGBD : SQLite
-- Création (depuis la racine du projet) :
--   sqlite3 app/flotte.sqlite < app/Base.sql

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS tentative_connexion;
DROP TABLE IF EXISTS jeton;
DROP TABLE IF EXISTS historique_kilometrage;
DROP TABLE IF EXISTS historique_statut;
DROP TABLE IF EXISTS reservation_voiture;
DROP TABLE IF EXISTS reservation;
DROP TABLE IF EXISTS statut_reservation;
DROP TABLE IF EXISTS vehicule;
DROP TABLE IF EXISTS type_vehicule;
DROP TABLE IF EXISTS utilisateur;

-- Table des utilisateurs
CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'employe',   -- 'employe', 'gestionnaire', 'admin'
    date_inscription TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    est_actif BOOLEAN DEFAULT TRUE
);

-- Table des jetons JWT (pour pouvoir les invalider à la déconnexion)
CREATE TABLE jeton (
    id_jeton INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    valeur TEXT NOT NULL,                 -- le JWT lui-même
    date_creation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_expiration TIMESTAMP NOT NULL,
    est_revoque BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);

-- Table des types de véhicule
CREATE TABLE type_vehicule (
    id_type INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_type VARCHAR(100) NOT NULL UNIQUE,
    description_type TEXT
);

-- Table des véhicules
CREATE TABLE vehicule (
    id_vehicule INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation VARCHAR(20) NOT NULL UNIQUE,
    marque VARCHAR(50) NOT NULL,
    modele VARCHAR(50) NOT NULL,
    id_type INT NOT NULL,
    nb_places INT NOT NULL,
    kilometrage INT NOT NULL DEFAULT 0,
    statut VARCHAR(20) NOT NULL DEFAULT 'disponible',   -- 'disponible', 'maintenance'
    date_ajout TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    est_actif BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (id_type) REFERENCES type_vehicule(id_type)
);

-- Table de référence des statuts de réservation
-- ("en cours" n'est pas un statut stocké : il dépend de l'heure, on le calcule à l'affichage)
CREATE TABLE statut_reservation (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,          -- utilisé dans le code : 'confirmee', 'terminee'...
    libelle TEXT NOT NULL,              -- affiché à l'écran : 'Confirmée', 'Terminée'...
    couleur TEXT,                       -- couleur du badge Bootstrap : 'success', 'danger'...
    est_final BOOLEAN NOT NULL DEFAULT 0,   -- 1 = plus aucune action possible
    ordre INTEGER NOT NULL DEFAULT 0
);

-- Table des réservations
CREATE TABLE reservation_voiture (
    id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_vehicule INT NOT NULL,
    id_utilisateur INT NOT NULL,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP NOT NULL,
    motif VARCHAR(255) NOT NULL,
    id_statut INT NOT NULL,             -- statut ACTUEL (modifié par UPDATE)
    km_depart INT NULL,
    km_retour INT NULL,
    date_reservation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_modification TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_statut) REFERENCES statut_reservation(id_statut),
    CHECK (date_fin > date_debut)
);

CREATE INDEX idx_res_vehicule_dates ON reservation_voiture(id_vehicule, date_debut, date_fin);
CREATE INDEX idx_res_utilisateur ON reservation_voiture(id_utilisateur);
CREATE INDEX idx_res_statut ON reservation_voiture(id_statut);

-- Historique des changements de statut (on y fait seulement des INSERT)
CREATE TABLE historique_statut (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL,
    id_statut INT NOT NULL,
    date_changement TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_reservation) REFERENCES reservation_voiture(id_reservation) ON DELETE CASCADE,
    FOREIGN KEY (id_statut) REFERENCES statut_reservation(id_statut)
);

-- Table historique du kilométrage
CREATE TABLE historique_kilometrage (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_vehicule INT NOT NULL,
    kilometrage INT NOT NULL,
    date_releve TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    id_reservation INT NULL,
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule) ON DELETE CASCADE,
    FOREIGN KEY (id_reservation) REFERENCES reservation_voiture(id_reservation) ON DELETE SET NULL
);

CREATE TABLE tentative_connexion(
    id_tentative INTEGER PRIMARY KEY AUTOINCREMENT,
    email VARCHAR(255) NOT NULL,
    adresse_ip VARCHAR(255) NOT NULL,
    date_tentative TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    succes BOOLEAN NOT NULL
);

CREATE INDEX idx_tentative_email_ip ON tentative_connexion(email, adresse_ip);
-- Insertion des données de test

-- 1. Utilisateurs (mot de passe pour tous : 1234)
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role) VALUES
('Rakoto', 'Admin', 'admin@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'admin'),
('Rabe', 'Gina', 'gestionnaire@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'gestionnaire'),
('Randria', 'Eric', 'employe@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe'),
('Andriamanga', 'Fara', 'employe2@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe');

-- 2. Types de véhicule
INSERT INTO type_vehicule (nom_type, description_type) VALUES
('Citadine', 'Petite voiture pour la ville'),
('Berline', 'Voiture confortable pour les longs trajets'),
('4x4', 'Véhicule tout-terrain'),
('Utilitaire', 'Transport de matériel'),
('Minibus', 'Transport de groupe');

-- 3. Véhicules
INSERT INTO vehicule (immatriculation, marque, modele, id_type, nb_places, kilometrage, statut) VALUES
('1001 TBA', 'Renault', 'Clio', 1, 5, 12000, 'disponible'),
('1002 TBB', 'Toyota', 'Yaris', 1, 5, 25400, 'disponible'),
('1003 TBC', 'Peugeot', '508', 2, 5, 48000, 'disponible'),
('1004 TBD', 'Toyota', 'Corolla', 2, 5, 61000, 'disponible'),
('1005 TBE', 'Toyota', 'Land Cruiser', 3, 7, 90500, 'disponible'),
('1006 TBF', 'Mitsubishi', 'Pajero', 3, 7, 75200, 'maintenance'),
('1007 TBG', 'Renault', 'Master', 4, 3, 110000, 'disponible'),
('1008 TBH', 'Peugeot', 'Partner', 4, 2, 54000, 'disponible'),
('1009 TBI', 'Toyota', 'Hiace', 5, 14, 132000, 'disponible'),
('1010 TBJ', 'Hyundai', 'H1', 5, 12, 87000, 'disponible'),
('1011 TBK', 'Kia', 'Picanto', 1, 4, 8000, 'disponible'),
('1012 TBL', 'Nissan', 'Patrol', 3, 7, 140000, 'maintenance');

-- 4. Kilométrage initial de chaque véhicule
INSERT INTO historique_kilometrage (id_vehicule, kilometrage)
SELECT id_vehicule, kilometrage FROM vehicule;

-- 5. Statuts de réservation
INSERT INTO statut_reservation (code, libelle, couleur, est_final, ordre) VALUES
('en_attente', 'En attente', 'warning', 0, 1),
('confirmee',  'Confirmée',  'info',    0, 2),
('terminee',   'Terminée',   'success', 1, 3),
('annulee',    'Annulée',    'danger',  1, 4);

-- 6. Réservations de test
-- Les dates s'écrivent simplement 'AAAA-MM-JJ HH:MM:SS'
INSERT INTO reservation_voiture (id_vehicule, id_utilisateur, date_debut, date_fin, motif, id_statut, km_depart, km_retour) VALUES
(1, 3, '2026-12-01 08:00:00', '2026-12-01 17:00:00', 'Visite client', (SELECT id_statut FROM statut_reservation WHERE code = 'terminee'), 11800, 12000),
(3, 4, '2026-12-03 09:00:00', '2026-12-03 12:00:00', 'Réunion', (SELECT id_statut FROM statut_reservation WHERE code = 'annulee'), NULL, NULL),
(1, 3, '2026-12-15 08:00:00', '2026-12-15 12:00:00', 'Rendez-vous banque', (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee'), NULL, NULL),
(1, 4, '2026-12-15 14:00:00', '2026-12-15 18:00:00', 'Formation', (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee'), NULL, NULL),
(5, 2, '2026-12-17 07:00:00', '2026-12-18 18:00:00', 'Mission terrain', (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee'), NULL, NULL),
(9, 4, '2026-12-20 06:00:00', '2026-12-20 20:00:00', 'Team building', (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee'), NULL, NULL);

-- Historique : le statut de départ de chaque réservation de test
INSERT INTO historique_statut (id_reservation, id_statut, date_changement)
SELECT id_reservation, id_statut, date_reservation FROM reservation_voiture;

INSERT INTO historique_kilometrage (id_vehicule, kilometrage, date_releve, id_reservation) VALUES
(1, 12000, '2026-12-01 17:00:00', 1);
