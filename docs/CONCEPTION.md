# Conception : Gestion de flotte / réservation de véhicules

## 1. Rôles

| Action | employe | gestionnaire | admin |
|---|:-:|:-:|:-:|
| Voir véhicules, détail, calendrier | ✔ | ✔ | ✔ |
| Réserver, voir / annuler / rendre ses réservations | ✔ | ✔ | ✔ |
| Ajouter / modifier un véhicule | | ✔ | ✔ |
| Changer le rôle des utilisateurs | | | ✔ |

Les droits sont vérifiés **dans le contrôleur** avec `Auth::exiger(['gestionnaire', 'admin'])`. Cacher un bouton ne suffit pas.

## 2. Base de données (`app/Base.sql`)

```
utilisateur (id_utilisateur, nom, prenom, email, mot_de_passe, role, date_inscription, est_actif)
jeton (id_jeton, #id_utilisateur, jti, date_creation, date_expiration, est_revoque)
type_vehicule (id_type, nom_type, description_type)
vehicule (id_vehicule, immatriculation, marque, modele, #id_type, nb_places, kilometrage, statut, date_ajout, est_actif)
statut_reservation (id_statut, code, libelle, couleur, est_final, ordre)
reservation_voiture (id_reservation, #id_vehicule, #id_utilisateur, date_debut, date_fin, motif, #id_statut, km_depart, km_retour, date_reservation, date_modification)
historique_statut (id_historique, #id_reservation, #id_statut, date_changement)
historique_kilometrage (id_historique, #id_vehicule, kilometrage, date_releve, #id_reservation)
```

- `vehicule.statut` : `disponible` ou `maintenance`
- `statut_reservation` : `en_attente` (prévu pour plus tard), `confirmee`, `terminee`, `annulee`. « En cours » n'est pas stocké : il est calculé à l'affichage (statut `confirmee` et heure de début passée).
- Changer de statut = **UPDATE** de `reservation_voiture.id_statut` (le statut actuel) **+ INSERT** dans `historique_statut` (la trace). C'est le même principe que `vehicule.kilometrage` et `historique_kilometrage`.
- Dans le code on utilise toujours le **code** du statut (`'terminee'`), jamais son id.

## 3. Authentification JWT

1. **Connexion** (`LoginController::connexion`) : l'email et le mot de passe sont vérifiés avec `password_verify`. On crée un JWT qui contient `id`, `jti` (identifiant unique) et `exp` (expiration au bout de 2 h). Le `jti` est enregistré dans la table `jeton`, et le JWT est mis dans un cookie `httponly`.
2. **À chaque page** (`Auth::utilisateur`) : on vérifie la signature et l'expiration du JWT, puis que son `jti` existe dans `jeton` avec `est_revoque = FALSE`. Ensuite on relit l'utilisateur en base (le rôle vient de la base, jamais du navigateur).
3. **Déconnexion** (`Auth::deconnecter`) : `est_revoque = TRUE`. Le jeton ne marche plus, même s'il n'est pas expiré.

Le secret du JWT est dans `app/config/config.php`.

## 4. Détection de conflit (le point important)

Dans `ReservationController::creer`, le serveur vérifie dans l'ordre :

1. le véhicule existe et n'est pas en maintenance ;
2. les dates sont valides, le début n'est pas passé et la fin est après le début ;
3. le motif est rempli ;
4. **pas de conflit** : `ReservationModel::getConflits()`.

Deux périodes se chevauchent si `debut1 < fin2 ET debut2 < fin1` :

```sql
SELECT * FROM reservation_voiture r
JOIN statut_reservation s ON s.id_statut = r.id_statut
WHERE r.id_vehicule = ? AND s.code <> 'annulee'
  AND r.date_debut < :fin AND r.date_fin > :debut
```

S'il y a un conflit, le formulaire est réaffiché avec la saisie de l'utilisateur et la liste des créneaux déjà pris. Une réservation 12h-14h juste après une réservation 8h-12h est acceptée.

## 5. Pages (routes)

| URL | Page |
|---|---|
| `/login`, `/logout` | connexion / déconnexion |
| `/vehicules?recherche=&type=&dispo=&tri=&ordre=&page=` | liste : filtre type et disponibilité, tri par colonne, pagination de 5 véhicules par page |
| `/vehicules/{id}` | détail : infos, réservations à venir, historique, kilométrage |
| `/vehicules/ajouter`, `/vehicules/{id}/modifier` | formulaire véhicule (gestionnaire et admin) |
| `/reservations/nouvelle` | formulaire de réservation |
| `/mes-reservations` | mes réservations : annuler (avant le début) ou rendre le véhicule (saisie du km) |
| `/calendrier?mois=AAAA-MM` | calendrier du mois |
| `/admin/utilisateurs` | gestion des rôles (admin) |
| toute autre adresse | page 404 |

## 6. Fichiers

```
app/
├── Base.sql
├── config/        config.php (BD + secret JWT), routes.php, services.php
├── models/        UtilisateurModel, JetonModel, TypeVehiculeModel, VehiculeModel, ReservationModel
├── controllers/   LoginController, VehiculeController, ReservationController, CalendrierController, AdminController
├── utils/         Jwt.php (créer / lire un JWT), Auth.php (connecter / utilisateur / deconnecter / exiger)
└── views/         Modal.php (gabarit), Login, Vehicules, VehiculeDetail, VehiculeForm,
                   ReservationForm, MesReservations, Calendrier, Utilisateurs, 404, 403
```
