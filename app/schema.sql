-- Script de création de la base de données : Gestion de flotte (réservation de véhicules)
-- SGBD : SQLite
-- Création (depuis la racine du projet) :
--   sqlite3 app/flotte.sqlite < app/schema.sql
--   sqlite3 app/flotte.sqlite < app/seed.sql

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS tentative_connexion;
DROP TABLE IF EXISTS reinitialisation_mdp;
DROP TABLE IF EXISTS jeton;
DROP TABLE IF EXISTS historique_kilometrage;
DROP TABLE IF EXISTS historique_statut;
DROP TABLE IF EXISTS ligne_reservation;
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
    description_type TEXT,
    prix_jour INTEGER NOT NULL DEFAULT 0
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

-- Table des réservations = la COMMANDE (l'en-tête)
-- Une réservation regroupe un ou plusieurs véhicules (voir ligne_reservation),
-- tous pris sur la même période.
CREATE TABLE reservation_voiture (
    id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP NOT NULL,
    motif VARCHAR(255) NOT NULL,
    id_statut INT NOT NULL,             -- statut ACTUEL (modifié par UPDATE)
    total INTEGER NOT NULL DEFAULT 0,   -- somme des sous-totaux, RECALCULÉE à chaque ajout / retrait de ligne
    date_reservation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_modification TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_statut) REFERENCES statut_reservation(id_statut),
    CHECK (date_fin > date_debut)
);

CREATE INDEX idx_res_dates ON reservation_voiture(date_debut, date_fin);
CREATE INDEX idx_res_utilisateur ON reservation_voiture(id_utilisateur);
CREATE INDEX idx_res_statut ON reservation_voiture(id_statut);

-- Lignes de la réservation = les LIGNES DE COMMANDE (un véhicule par ligne)
CREATE TABLE ligne_reservation (
    id_ligne INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL,
    id_vehicule INT NOT NULL,
    prix_jour INTEGER NOT NULL,         -- COPIE du prix du type au moment de la réservation
    nb_jours INTEGER NOT NULL,
    sous_total INTEGER NOT NULL,        -- prix_jour x nb_jours
    km_depart INT NULL,                 -- relevés au retour de CE véhicule
    km_retour INT NULL,
    FOREIGN KEY (id_reservation) REFERENCES reservation_voiture(id_reservation) ON DELETE CASCADE,
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule),
    UNIQUE (id_reservation, id_vehicule),   -- un véhicule une seule fois par réservation
    CHECK (nb_jours > 0)
);

CREATE INDEX idx_ligne_vehicule ON ligne_reservation(id_vehicule);
CREATE INDEX idx_ligne_reservation ON ligne_reservation(id_reservation);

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

-- Mot de passe oublié : un jeton aléatoire par demande de réinitialisation
CREATE TABLE reinitialisation_mdp (
    id_reinitialisation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    jeton_hash VARCHAR(64) NOT NULL UNIQUE,   -- empreinte SHA-256 du jeton (le jeton lui-même n'est jamais stocké)
    date_creation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_expiration TIMESTAMP NOT NULL,       -- après cette date, le jeton ne marche plus
    date_utilisation TIMESTAMP NULL,          -- rempli quand le jeton a servi (usage unique)
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);
