-- Données de test (mot de passe de tous les comptes : 1234)

INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, email_verifie_le) VALUES
('Rakoto', 'Admin', 'admin@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'admin', datetime('now', 'localtime')),
('Rabe', 'Gina', 'gestionnaire@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'gestionnaire', datetime('now', 'localtime')),
('Randria', 'Eric', 'employe@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe', datetime('now', 'localtime')),
('Andriamanga', 'Fara', 'employe2@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe', datetime('now', 'localtime'));

-- Utilisateur déjà dans la corbeille (démonstration)
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, email_verifie_le, deleted_at) VALUES
('Rasoanaivo', 'Lova', 'lova@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe', datetime('now', 'localtime'), '2026-12-06 14:30:00');

INSERT INTO type_vehicule (nom_type, description_type, prix_jour) VALUES
('Citadine', 'Petite voiture pour la ville', 50000),
('Berline', 'Voiture confortable pour les longs trajets', 80000),
('4x4', 'Véhicule tout-terrain', 120000),
('Utilitaire', 'Transport de matériel', 100000),
('Minibus', 'Transport de groupe', 150000);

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

-- Véhicule déjà dans la corbeille (démonstration)
INSERT INTO vehicule (immatriculation, marque, modele, id_type, nb_places, kilometrage, statut, deleted_at) VALUES
('1013 TBM', 'Renault', 'Kangoo', 4, 3, 46000, 'disponible', '2026-12-05 10:00:00');

INSERT INTO historique_kilometrage (id_vehicule, kilometrage)
SELECT id_vehicule, kilometrage FROM vehicule;

INSERT INTO statut_reservation (code, libelle, couleur, est_final, ordre) VALUES
('en_attente', 'En attente', 'warning', 0, 1),
('confirmee',  'Confirmée',  'info',    0, 2),
('terminee',   'Terminée',   'success', 1, 3),
('annulee',    'Annulée',    'danger',  1, 4),
('refusee', 'Refusée' , 'danger' , 1 , 5);

INSERT INTO reservation_voiture (id_utilisateur, date_debut, date_fin, motif, id_statut) VALUES
(3, '2026-12-01 08:00:00', '2026-12-01 17:00:00', 'Visite client',       (SELECT id_statut FROM statut_reservation WHERE code = 'terminee')),
(4, '2026-12-03 09:00:00', '2026-12-03 12:00:00', 'Réunion',             (SELECT id_statut FROM statut_reservation WHERE code = 'annulee')),
(3, '2026-12-15 08:00:00', '2026-12-15 12:00:00', 'Rendez-vous banque',  (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(4, '2026-12-15 14:00:00', '2026-12-15 18:00:00', 'Formation',           (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(2, '2026-12-17 07:00:00', '2026-12-18 18:00:00', 'Mission terrain',     (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(4, '2026-12-20 06:00:00', '2026-12-20 20:00:00', 'Team building',       (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(3, '2026-12-22 08:00:00', '2026-12-23 17:00:00', 'Séminaire Antsirabe', (SELECT id_statut FROM statut_reservation WHERE code = 'en_attente'));


INSERT INTO ligne_reservation (id_reservation, id_vehicule, prix_jour, nb_jours, sous_total, km_depart, km_retour) VALUES
(1, 1,  50000, 1,  50000, 11800, 12000),
(2, 3,  80000, 1,  80000, NULL, NULL),
(3, 1,  50000, 1,  50000, NULL, NULL),
(4, 1,  50000, 1,  50000, NULL, NULL),
(5, 5, 120000, 2, 240000, NULL, NULL),
(5, 7, 100000, 2, 200000, NULL, NULL),
(6, 9, 150000, 1, 150000, NULL, NULL),
(6, 10, 150000, 1, 150000, NULL, NULL), 
(7, 2,  50000, 2, 100000, NULL, NULL),
(7, 3,  80000, 2, 160000, NULL, NULL);

-- Total = somme des lignes
UPDATE reservation_voiture
SET total = (SELECT COALESCE(SUM(sous_total), 0) FROM ligne_reservation l WHERE l.id_reservation = reservation_voiture.id_reservation);

INSERT INTO historique_statut (id_reservation, id_statut_ancien, id_statut, id_utilisateur, date_changement)
SELECT id_reservation, NULL, id_statut, id_utilisateur, date_reservation FROM reservation_voiture;

INSERT INTO historique_kilometrage (id_vehicule, kilometrage, date_releve, id_reservation) VALUES
(1, 12000, '2026-12-01 17:00:00', 1);

-- Exemples de journal (données de démonstration)
INSERT INTO audit_log (id_utilisateur, action, cible, details, adresse_ip, date_action) VALUES
(1, 'changement_role', 'gestionnaire@flotte.mg', 'employe -> gestionnaire', '192.168.1.10', '2026-12-08 09:15:00'),
(NULL, 'connexion_echouee', 'inconnu@flotte.mg', 'Mot de passe incorrect', '192.168.1.20', '2026-12-09 18:42:00'),
(1, 'connexion_echouee', 'employe@flotte.mg', 'Mot de passe incorrect', '192.168.1.10', '2026-12-10 08:05:00');

