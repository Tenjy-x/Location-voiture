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

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-12-11 |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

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

| Fonction                                                           | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------ | ---- | ---- | -------------------------------------- |
| Alerte de stock bas, avec un seuil défini                          | [ ]  | …    | …                                      |
| Alerte de commandes en retard                                      | [ ]  | …    | …                                      |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ]  | …    | …                                      |
| Lien de chaque alerte vers la liste filtrée correspondante         | [ ]  | …    | …                                      |
| Calcul des alertes réalisé côté base de données                    | [ ]  | …    | …                                      |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : …
- Critère d'une commande en retard : …

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
…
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

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | opencode (modèle big-pickle) | Créer l'écran de corbeille, la restauration et la suppression définitive depuis la corbeille | Corbeille 200 pour admin et gestionnaire, 403 pour un employé ; restauration d'un véhicule et d'un utilisateur ; suppression définitive réservée à l'admin (403 pour le gestionnaire) ; journal mis à jour | Ajout de `restaurer()` / `getVehiculesSupprimes()` / `getUtilisateursSupprimes()`, des routes `/corbeille...` et des actions de journal `restauration_vehicule`, `suppression_definitive_utilisateur` |
| 1 | opencode (modèle big-pickle) | Empêcher la suppression définitive d'un élément encore lié | Un utilisateur avec réservations est refusé ; un véhicule avec réservations est refusé ; un élément actif envoyé à la corbeille renvoie 404 | Ajout de `UtilisateurModel::aDesDonneesLiees()` et contrôle de `deleted_at` avant toute action de corbeille |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

`VehiculeModel::compterReservations()` faisait un `UPDATE` au lieu d'un `SELECT COUNT`, donc le contrôle avant suppression définitive renvoyait toujours zéro (et modifiait le véhicule au passage). Repéré en relisant la méthode pendant les tests de la corbeille ; corrigé par une requête `SELECT COUNT(*)` sur `ligne_reservation`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
