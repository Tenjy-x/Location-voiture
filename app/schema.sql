-- Base SQLite de la gestion de flotte
-- sqlite3 app/flotte.sqlite < app/schema.sql
-- sqlite3 app/flotte.sqlite < app/seed.sql

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS audit_log;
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
DROP TABLE IF EXISTS preference_utilisateur;

CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'employe',   -- 'employe', 'gestionnaire', 'admin'
    date_inscription TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    deleted_at TIMESTAMP NULL,
    email_verifie_le TIMESTAMP NULL,
    email_en_attente VARCHAR(255) DEFAULT NULL                      
);

-- Jetons JWT, gardés pour pouvoir les invalider à la déconnexion
CREATE TABLE jeton (
    id_jeton INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    valeur TEXT NOT NULL,
    date_creation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_expiration TIMESTAMP NOT NULL,
    est_revoque BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);

CREATE TABLE type_vehicule (
    id_type INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_type VARCHAR(100) NOT NULL UNIQUE,
    description_type TEXT,
    prix_jour INTEGER NOT NULL DEFAULT 0
);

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
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (id_type) REFERENCES type_vehicule(id_type)
);

-- "En cours" n'est pas un statut : on le calcule avec l'heure
CREATE TABLE statut_reservation (
    id_statut INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,          -- 'confirmee', 'terminee'...
    libelle TEXT NOT NULL,              -- texte affiché
    couleur TEXT,                       -- couleur du badge Bootstrap
    est_final BOOLEAN NOT NULL DEFAULT 0,
    ordre INTEGER NOT NULL DEFAULT 0
);

-- Une réservation = une commande. Ses véhicules sont dans ligne_reservation.
CREATE TABLE reservation_voiture (
    id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP NOT NULL,
    motif VARCHAR(255) NOT NULL,
    id_statut INT NOT NULL,
    total INTEGER NOT NULL DEFAULT 0,   -- somme des lignes, recalculée à chaque changement
    cle_envoi VARCHAR(32) UNIQUE,       -- clé du formulaire, pour ne pas créer deux fois la même demande
    date_reservation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_modification TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_statut) REFERENCES statut_reservation(id_statut),
    CHECK (date_fin > date_debut)
);

CREATE INDEX idx_res_dates ON reservation_voiture(date_debut, date_fin);
CREATE INDEX idx_res_utilisateur ON reservation_voiture(id_utilisateur);
CREATE INDEX idx_res_statut ON reservation_voiture(id_statut);

-- Une ligne = un véhicule de la réservation
CREATE TABLE ligne_reservation (
    id_ligne INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL,
    id_vehicule INT NOT NULL,
    prix_jour INTEGER NOT NULL,         -- copié au moment de la réservation
    nb_jours INTEGER NOT NULL,
    sous_total INTEGER NOT NULL,
    km_depart INT NULL,
    km_retour INT NULL,
    FOREIGN KEY (id_reservation) REFERENCES reservation_voiture(id_reservation) ON DELETE CASCADE,
    FOREIGN KEY (id_vehicule) REFERENCES vehicule(id_vehicule),
    UNIQUE (id_reservation, id_vehicule),
    CHECK (nb_jours > 0)
);

CREATE INDEX idx_ligne_vehicule ON ligne_reservation(id_vehicule);
CREATE INDEX idx_ligne_reservation ON ligne_reservation(id_reservation);

-- Une ligne par changement : de quel statut à quel statut, par qui, quand
CREATE TABLE historique_statut (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INT NOT NULL,
    id_statut_ancien INT NULL,          -- vide à la création de la réservation
    id_statut INT NOT NULL,             -- nouveau statut
    id_utilisateur INT NULL,            -- qui a fait le changement
    date_changement TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_reservation) REFERENCES reservation_voiture(id_reservation) ON DELETE CASCADE,
    FOREIGN KEY (id_statut_ancien) REFERENCES statut_reservation(id_statut),
    FOREIGN KEY (id_statut) REFERENCES statut_reservation(id_statut),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur)
);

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


-- Mot de passe oublié
CREATE TABLE reinitialisation_mdp (
    id_reinitialisation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    jeton_hash VARCHAR(64) NOT NULL UNIQUE,   -- hash du jeton, pas le jeton
    date_creation TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    date_expiration TIMESTAMP NOT NULL,
    date_utilisation TIMESTAMP NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);


--Table de verification d'email

CREATE TABLE verification_email(
    id_verification INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NOT NULL,
    email_cible VARCHAR(255) NOT NULL,
    jeton_hash VARCHAR(64) NOT NULL UNIQUE,
    date_expiration TIMESTAMP NOT NULL,
    date_utilisation TIMESTAMP NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);

CREATE TABLE preference_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY, 
    langue VARCHAR(2) NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1,  -- 1 = oui, 0 = non
    date_modification TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);

-- Journal des actions sensibles (AuditLog)
CREATE TABLE audit_log (
    id_log INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INT NULL,             -- auteur de l'action, NULL si inconnu (ex : email inexistant)
    action VARCHAR(50) NOT NULL,         -- code de l'action : 'connexion_echouee', 'changement_role'...
    cible VARCHAR(255) NULL,             -- sur quoi/qui porte l'action (email, immatriculation...)
    details TEXT NULL,                   -- complément lisible, sans secret
    adresse_ip VARCHAR(255) NULL,
    date_action TIMESTAMP DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
);

CREATE INDEX idx_audit_date ON audit_log(date_action);
CREATE INDEX idx_audit_action ON audit_log(action);
CREATE INDEX idx_audit_utilisateur ON audit_log(id_utilisateur);
