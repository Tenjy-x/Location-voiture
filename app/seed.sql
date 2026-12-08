-- Insertion des données de test

-- 1. Utilisateurs (mot de passe pour tous : 1234)
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role) VALUES
('Rakoto', 'Admin', 'admin@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'admin'),
('Rabe', 'Gina', 'gestionnaire@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'gestionnaire'),
('Randria', 'Eric', 'employe@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe'),
('Andriamanga', 'Fara', 'employe2@flotte.mg', '$2y$12$wSq8mOIXqtyOgdxz9S5FueDX9anKs2.DNjZQiBpyV3D6TERY6CJlS', 'employe');

-- 2. Types de véhicule
INSERT INTO type_vehicule (nom_type, description_type, prix_jour) VALUES
('Citadine', 'Petite voiture pour la ville', 50000),
('Berline', 'Voiture confortable pour les longs trajets', 80000),
('4x4', 'Véhicule tout-terrain', 120000),
('Utilitaire', 'Transport de matériel', 100000),
('Minibus', 'Transport de groupe', 150000);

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
('annulee',    'Annulée',    'danger',  1, 4),
('refusee', 'Refusée' , 'danger' , 1 , 5);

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