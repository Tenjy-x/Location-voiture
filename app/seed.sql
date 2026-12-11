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

-- 6. Réservations de test (l'en-tête : qui, quand, pourquoi, statut)
-- Les dates s'écrivent simplement 'AAAA-MM-JJ HH:MM:SS'. Le total est calculé plus bas.
INSERT INTO reservation_voiture (id_utilisateur, date_debut, date_fin, motif, id_statut) VALUES
(3, '2026-12-01 08:00:00', '2026-12-01 17:00:00', 'Visite client',       (SELECT id_statut FROM statut_reservation WHERE code = 'terminee')),
(4, '2026-12-03 09:00:00', '2026-12-03 12:00:00', 'Réunion',             (SELECT id_statut FROM statut_reservation WHERE code = 'annulee')),
(3, '2026-12-15 08:00:00', '2026-12-15 12:00:00', 'Rendez-vous banque',  (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(4, '2026-12-15 14:00:00', '2026-12-15 18:00:00', 'Formation',           (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(2, '2026-12-17 07:00:00', '2026-12-18 18:00:00', 'Mission terrain',     (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(4, '2026-12-20 06:00:00', '2026-12-20 20:00:00', 'Team building',       (SELECT id_statut FROM statut_reservation WHERE code = 'confirmee')),
(3, '2026-12-22 08:00:00', '2026-12-23 17:00:00', 'Séminaire Antsirabe', (SELECT id_statut FROM statut_reservation WHERE code = 'en_attente'));


INSERT INTO ligne_reservation (id_reservation, id_vehicule, prix_jour, nb_jours, sous_total, km_depart, km_retour) VALUES
(1, 1,  50000, 1,  50000, 11800, 12000),   -- Clio, rendue
(2, 3,  80000, 1,  80000, NULL, NULL),     -- 508 (réservation annulée)
(3, 1,  50000, 1,  50000, NULL, NULL),     -- Clio le matin
(4, 1,  50000, 1,  50000, NULL, NULL),     -- Clio l'après-midi
(5, 5, 120000, 2, 240000, NULL, NULL),     -- Mission terrain : Land Cruiser...
(5, 7, 100000, 2, 200000, NULL, NULL),     -- ... + Master
(6, 9, 150000, 1, 150000, NULL, NULL),     -- Team building : Hiace...
(6, 10, 150000, 1, 150000, NULL, NULL),    -- ... + H1
(7, 2,  50000, 2, 100000, NULL, NULL),     -- Séminaire : Yaris...
(7, 3,  80000, 2, 160000, NULL, NULL);     -- ... + 508

-- Total de chaque réservation = somme de ses lignes
UPDATE reservation_voiture
SET total = (SELECT COALESCE(SUM(sous_total), 0) FROM ligne_reservation l WHERE l.id_reservation = reservation_voiture.id_reservation);

-- Historique : le statut de départ de chaque réservation de test
INSERT INTO historique_statut (id_reservation, id_statut, date_changement)
SELECT id_reservation, id_statut, date_reservation FROM reservation_voiture;

INSERT INTO historique_kilometrage (id_vehicule, kilometrage, date_releve, id_reservation) VALUES
(1, 12000, '2026-12-01 17:00:00', 1);