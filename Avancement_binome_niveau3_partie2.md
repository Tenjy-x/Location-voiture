# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                          |
| ------------------------------------------- | ----------------------------------------------- |
| Membre 1 (nom, prénom)                      | Tenjy-x                                         |
| ETU 1 (numéro étudiant du membre 1)         | 3920                                            |
| Membre 2 (nom, prénom)                      | Harena06                                        |
| ETU 2 (numéro étudiant du membre 2)         | 4161                                            |
| Contexte choisi (gargote, papeterie, autre) | Location                                        |
| Nom du projet                               | Location-voiture                                |
| Adresse du dépôt Git                        | https://github.com/Tenjy-x/Location-voiture.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [X] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| #   | Étape                                    | Statut   | Date de fin |
| --- | ---------------------------------------- | -------- | ----------- |
| 1   | Corbeille et restauration                | Terminé  | 2026-12-11  |
| 2   | Alertes du tableau de bord               | Terminé  | 2026-12-14  |
| 3   | Préférences de l'utilisateur             | Terminé  | 2026-12-11  |
| 4   | Gestion de la perte de connexion         | Bloqué   | …           |
| 5   | Contrôle qualité final                   | En cours | …           |
| 6   | Jalon final du niveau 3 et démonstration | En cours | …           |

---

## Étape 1 : Corbeille et restauration

| Fonction                                                                | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ---- | -------------------------------------- |
| Écran de la corbeille (éléments dont `deleted_at` est rempli)           | [x]  | 2026-12-11 | 4161                                   |
| Restauration d'un élément                                               | [x]  | 2026-12-11 | 4161                                   |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x]  | 2026-12-11 | 4161                                   |
| Restauration et suppression définitive écrites dans le journal          | [x]  | 2026-12-11 | 4161                                   |
| Règle appliquée aux données liées lors d'une restauration               | [x]  | 2026-12-11 | 4161                                   |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restaurer un élément ne restaure que lui-même : il n'y a pas de restauration en cascade. La suppression logique ne supprime pas les données liées (réservations, historique, jetons) ; elles restent en base et redeviennent visibles avec l'élément restauré. La suppression définitive est refusée si un véhicule a des réservations ou si un utilisateur a des réservations / un historique, pour ne pas casser les clés étrangères ni perdre la traçabilité.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. On garde les éléments jusqu'à une suppression définitive explicite, faite par un administrateur et écrite dans le journal. Cela laisse le temps de restaurer une suppression faite par erreur et évite qu'un vidage automatique détruise des éléments encore référencés par des réservations.

---

## Étape 2 : Alertes du tableau de bord

| Fonction                                                           | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------ | ---- | ---------- | -------------------------------------- |
| Alerte de stock bas, avec un seuil défini                          | [x]  | 2026-12-14 | 4161                                   |
| Alerte de commandes en retard                                      | [x]  | 2026-12-14 | 4161                                   |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x]  | 2026-12-14 | 4161                                   |
| Lien de chaque alerte vers la liste filtrée correspondante         | [x]  | 2026-12-14 | 4161                                   |
| Calcul des alertes réalisé côté base de données                    | [x]  | 2026-12-14 | 4161                                   |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe = 3. Dans ce projet (location de véhicules), le « stock » correspond aux véhicules disponibles maintenant ; l'alerte se déclenche quand le nombre de véhicules disponibles est strictement inférieur à 3.
- Critère d'une commande en retard : une réservation confirmée (`statut = confirmee`) dont la `date_fin` est dépassée (`date_fin < datetime('now','localtime')`) et qui a encore au moins une ligne non rendue (`km_retour IS NULL`).

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Véhicules disponibles maintenant (actifs, non en maintenance, non occupés)
SELECT COUNT(*) AS total
FROM vehicule v
WHERE v.deleted_at IS NULL
  AND v.statut = 'disponible'
  AND NOT EXISTS (
      SELECT 1
      FROM ligne_reservation l
      JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
      JOIN statut_reservation s ON s.id_statut = r.id_statut
      WHERE l.id_vehicule = v.id_vehicule
        AND s.code = 'confirmee'
        AND l.km_retour IS NULL
        AND r.date_debut <= datetime('now', 'localtime')
        AND r.date_fin > datetime('now', 'localtime')
  );
-- Alerte stock bas si ce total < 3 (seuil fixe).

-- Alerte "commandes/réservations en retard" (calcul SQL)
SELECT COUNT(*) AS total
FROM ligne_reservation l
JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
JOIN statut_reservation s ON s.id_statut = r.id_statut
WHERE s.code = 'confirmee'
  AND l.km_retour IS NULL
  AND r.date_fin < datetime('now', 'localtime');
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction                                                                           | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma             | [x]  | 2026-12-11 | 3920                                   |
| Choix de la langue (au moins deux langues pour les libellés principaux)            | [x]  | 2026-12-11 | 3920                                   |
| Activation et désactivation des notifications                                      | [x]  | 2026-12-11 | 3920                                   |
| Préférences enregistrées côté serveur                                              | [x]  | 2026-12-11 | 3920                                   |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x]  | 2026-12-11 | 3920                                   |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction                                                | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Message clair lorsqu'une requête échoue faute de réseau | [x]  | 2026-13-12 | 3920                                   |
| Saisie du formulaire conservée après l'échec            | []   | 2026-13-12 | 3920                                   |
| Bouton pour réessayer                                   | []   | 2026-13-12 | 3920                                   |
| Détection de l'état en ligne ou hors ligne              | [x]  | 2026-13-12 | 3920                                   |
| Aucun doublon créé lorsque l'utilisateur réessaie       | [x]  | 2026-13-12 | 3920                                   |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**
J’ai rempli le formulaire, puis j’ai choisi Lent 3G dans Chrome. J’ai envoyé la réservation puis j’ai arrêté son chargement  avant de rétablir le réseau.Le résultat doit afficher seulement une ligne dans l'onglet réseau

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

---
Si l’utilisateur renvoie le formulaire parce que la réponse n’est pas arrivée, le serveur peut enregistrer deux fois la même réservation par exemple.
## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé                | Demande faite (résumée)                                                                      | Vérification effectuée                                                                                                                                                                                     | Modifications apportées au résultat                                                                                                                                                                   |
| ----- | ---------------------------- | -------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1     | opencode (modèle big-pickle) | Créer l'écran de corbeille, la restauration et la suppression définitive depuis la corbeille | Corbeille 200 pour admin et gestionnaire, 403 pour un employé ; restauration d'un véhicule et d'un utilisateur ; suppression définitive réservée à l'admin (403 pour le gestionnaire) ; journal mis à jour | Ajout de `restaurer()` / `getVehiculesSupprimes()` / `getUtilisateursSupprimes()`, des routes `/corbeille...` et des actions de journal `restauration_vehicule`, `suppression_definitive_utilisateur` |
| 1     | opencode (modèle big-pickle) | Empêcher la suppression définitive d'un élément encore lié                                   | Un utilisateur avec réservations est refusé ; un véhicule avec réservations est refusé ; un élément actif envoyé à la corbeille renvoie 404                                                                | Ajout de `UtilisateurModel::aDesDonneesLiees()` et contrôle de `deleted_at` avant toute action de corbeille                                                                                           |
| 2     | opencode (modèle big-pickle) | Ajouter les alertes du tableau de bord (stock bas + réservations en retard) avec lien filtré | `php -l` OK ; dashboard 200 avec bloc Alertes/icônes ; lien `/vehicules?dispo=disponible` et `/reservations?retard=1` présents ; filtre retard 200                                                         | Seuil fixe (3) côté contrôleur, calculs SQL (`compterDisponibles`, `compterEnRetard`), filtre `retard=1` dans la liste des réservations, icônes SVG + texte (pas couleur seule)                       |
| 3     | Claude                       | Activer / désactiver les notifications <br>                                                  | Refus d'une réservation avec notifications désactivées : aucun mail ; activées : mail écrit dans `app/log/mails.log` \| <br>                                                                               | Les mails de sécurité (mot de passe oublié, vérification) partent toujours, même si les notifications sont désactivées                                                                                |
| 3     | Claude                       | <br> Retrouver les préférences depuis un autre navigateur<br>                                | <br>Passage en anglais, déconnexion, connexion dans une autre session : page toujours en anglais<br>                                                                                                       | <br>Rien, les préférences sont en base donc ça marchait directement<br>                                                                                                                               |
| 4     | Claude                       | Détecter l'état en ligne / hors ligne                                                        | Coupure, puis réseau remis, Réessayer : une seule réservation créée<br>                                                                                                                                    |                                                                                                                                                                                                       |
| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | copilote | Créer l'écran de corbeille, la restauration et la suppression définitive depuis la corbeille, corbeille 200 pour admin et gestionnaire, 403 pour un employé ; restauration d'un véhicule et d'un utilisateur ; suppression définitive réservée à l'admin (403 pour le gestionnaire) ; journal mis à jour | Ajout de `restaurer()` / `getVehiculesSupprimes()` / `getUtilisateursSupprimes()`, des routes `/corbeille...` et des actions de journal `restauration_vehicule`, `suppression_definitive_utilisateur` |
| 1 | copilote | Empêcher la suppression définitive d'un élément encore lié | Un utilisateur avec réservations est refusé ; un véhicule avec réservations est refusé ; un élément actif envoyé à la corbeille renvoie 404, ajout de `UtilisateurModel::aDesDonneesLiees()` et contrôle de `deleted_at` avant toute action de corbeille |
| 2 | copilote | Ajouter les alertes du tableau de bord (stock bas + réservations en retard) avec lien filtré,`php -l` OK ; dashboard 200 avec bloc Alertes/icônes ; lien `/vehicules?dispo=disponible` et `/reservations?retard=1` présents ; filtre retard 200 | Seuil fixe (3) côté contrôleur, calculs SQL (`compterDisponibles`, `compterEnRetard`), filtre `retard=1` dans la liste des réservations, icônes SVG + texte (pas couleur seule) |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

`VehiculeModel::compterReservations()` faisait un `UPDATE` au lieu d'un `SELECT COUNT`, donc le contrôle avant suppression définitive renvoyait toujours zéro (et modifiait le véhicule au passage). Repéré en relisant la méthode pendant les tests de la corbeille ; corrigé par une requête `SELECT COUNT(*)` sur `ligne_reservation`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ----- | ------- | ------------- | -------- |
| …    | …     | …       | …             | …        |

---

## Répartition du travail pour la partie 2

| Membre              | Principales contributions |
| ------------------- | ------------------------- |
| Membre 1 (ETU 3920) | Etape 3 , 4 , 5           |
| Membre 2 (ETU 4161) | Etape 1 , 2 , 6           |

---

## Bilan final du projet

**Points réussis :** Corbeille , Preference , Tableau de Bord 

**Difficultés principales du projet :** Reseau

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** 

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** On a l'a beaucoup utiliser parce que ca devient plus compliqué

**Points à reprendre avec l'enseignant :** Gestion de la perte de connexion
