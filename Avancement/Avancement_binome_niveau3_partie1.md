# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                          |
| ------------------------------------------- | ----------------------------------------------- |
| Membre 1 (user git)                         | Tenjy-x                                         |
| ETU 1 (numéro étudiant du membre 1)         | 3920                                            |
| Membre 2 (user git)                         | Harena06                                        |
| ETU 2 (numéro étudiant du membre 2)         | 4161                                            |
| Contexte choisi (gargote, papeterie, autre) | Location                                        |
| Nom du projet                               | Location-Voiture                                |
| Adresse du dépôt Git                        | https://github.com/Tenjy-x/Location-voiture.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| #   | Étape                                              | Statut   | Date de fin |
| --- | -------------------------------------------------- | -------- | ----------- |
| 1   | Mot de passe oublié                                | En cours | …           |
| 2   | Vérification de l'adresse e-mail                   | En cours | …           |
| 3   | Journal des actions sensibles                      | Terminé  | 2026-12-11  |
| 4   | Historique des changements de statut des commandes | À faire  | …           |
| 5   | Tests de sécurité de la partie 1                   | À faire  | …           |
| 6   | Jalon de la partie 1                               | À faire  | …           |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Page de demande de réinitialisation                     | [x]  | 2026-12-11 | 3920                                   |
| Jeton aléatoire stocké avec une date d'expiration       | [x]  | 2026-12-11 | 3920                                   |
| Lien de réinitialisation envoyé (envoi réel ou simulé)  | [x]  | 2026-12-11 | 3920                                   |
| Page de saisie du nouveau mot de passe                  | [x]  | 2026-12-11 | 3920                                   |
| Jeton à usage unique, invalidé après emploi             | [x]  | 2026-12-11 | 3920                                   |
| Message identique que le compte existe ou non           | [ ]  | …          | …                                      |
| Limite du nombre de demandes par adresse ou par période | [ ]  | …          | …                                      |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes , si quelqu'un d'autre accède au lien plus tard , il ne peut plus s'en servie et l'utilisateur a le temps de recevoir l'e-mail, même s'il arrive en retard ou tombe dans les spams
- Jeton stocké en clair ou haché, avec la raison : Jeton hashe,le jeton sert à changer un mot de passe, il est donc aussi sensible qu'un mot de passe
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Simule , dans log/mails.log

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien permet de changer le mot de passe sans avoir l'ancien, donc c'est un peu comme une clé. Si il marche trop longtemps, quelqu'un d'autre peut le trouver plus tard

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                            | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Champ de suivi de la vérification (`email_verifie_le`, `email_en_attente`) | [x]  | 2026-12-11 | 4161                                   |
| Lien de vérification envoyé à l'inscription (simulé dans `app/mail.log`) | [x]  | 2026-12-11 | 4161                                   |
| Renvoi possible du lien                                             | [ ]  | …          | …                                      |
| Accès limité tant que l'adresse n'est pas vérifiée                  | [x]  | 2026-12-11 | 4161                                   |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ]  | …          | …                                      |
| Ancienne adresse conservée jusqu'à la confirmation                  | [ ]  | …          | …                                      |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Tant que `email_verifie_le` est vide, la connexion est refusée : aucune session n'est ouverte et toutes les fonctions sont donc bloquées, sauf la page de connexion et le lien de vérification. Cela évite qu'un compte créé avec l'adresse d'autrui serve à réserver des véhicules ou à recevoir des notifications, et oblige à prouver qu'on possède bien l'adresse. L'inscription ne connecte plus automatiquement l'utilisateur.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-11 | 4161 |
| Connexions échouées enregistrées | [x] | 2026-12-11 | 4161 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | 4161 |
| Changements de rôle enregistrés | [x] | 2026-12-11 | 4161 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | 4161 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | 4161 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | 4161 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `connexion_echouee` | Repérer une attaque par force brute ou des identifiants erronés ; complète la limite de tentatives. |
| `connexion_bloquee` | Tracer le moment où le seuil de tentatives est atteint, pour pouvoir réagir. |
| `changement_role` | Une élévation de privilèges est sensible : il faut savoir qui a donné quel rôle et quand. |
| `suppression_vehicule` (logique) | Vérifier qui a retiré un véhicule de la flotte sans perdre son historique. |
| `suppression_definitive_vehicule` | Action irréversible : indispensable pour l'audit. |
| `desactivation_utilisateur` | Savoir qui a retiré l'accès à un compte. |
| `reactivation_utilisateur` | Tracer la remise en service d'un compte. |

Le journal ne contient que l'auteur, le code de l'action, la cible, un détail lisible, l'adresse IP et la date : ni mot de passe, ni jeton, ni contenu de formulaire sensible.

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction                                                                        | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x]  | 07/12/2026 | 3920                                   |
| Enregistrement automatique à chaque changement de statut                        | [x]  | 07/12/2026 | 3920                                   |
| Affichage chronologique dans le détail d'une commande                           | [x]  | 08/12/2026 | 3920                                   |
| Transitions de statut autorisées définies et contrôlées côté serveur            | [x]  | 09/12/2026 | 3920                                   |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé                                                  |
| ---------------- | ------------------------- | -------------------------------------------------------------- |
| (creation)       | en attente                | tout sauf visiteur                                             |
| en attente       | confirmee                 | gestionnaire                                                   |
| en attente       | refusee                   | gestionnaire                                                   |
| en attente       | annulee                   | demandeur , gestionnaire , admin                               |
| confirmee        | annulee                   | demandeur , gestionnaire , admin                               |
| Confirmee        | terminee                  | demandeur , gestionnaire , admin , quand le vehicule est rendu |
| terminee         | aucun                     | personne                                                       |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test                                                  | Résultat attendu                         | Résultat constaté                                                                                                 |
| ----------------------------------------------------- | ---------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Jeton de réinitialisation expiré                      | Refusé avec un message clair             | …                                                                                                                 |
| Jeton de réinitialisation déjà utilisé                | Refusé                                   | Ce lien est invalide ou a expire                                                                                  |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Si un compte existe avec cette adresse, un lien de reinitialisation vient d'etre envoyé.                          |
| Plusieurs demandes rapprochées                        | Limite appliquée                         | …                                                                                                                 |
| Accès au journal avec un compte non administrateur    | Refus (403)                              | 403 constaté avec un compte employé ; l'administrateur voit la page (200)                                         |
| Changement de statut non autorisé par un utilisateur  | Refus                                    | Un employé qui valide ou refuse une demande reçoit une 403. Annuler la réservation d'un autre donne aussi une 403 |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**
26e7d930ff526edce1df2cd01bc49fb89e8aa5b7
---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée)                                                              | Vérification effectuée                                                                                                            | Modifications apportées au résultat |
| ----- | ------------- | ------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------- |
| 1     | Claude        | Créer la page de demande de réinitialisation du mot de passe                         | Page ouverte dans le navigateur,                                                                                                  | …                                   |
| 1     | Claude        | Générer un jeton aléatoire stocké avec une date d'expiration                         |                                                                                                                                   |                                     |
| 1     | Claude        | Envoi du lien de reinitialisation                                                    | Lecture de app/log/mail                                                                                                           |                                     |
| 1     | Claude        | créer la page de saisie du nouveau mot de passe, puis rendre le jeton à usage unique | lien valide, faux jeton, confirmation différente, lien expiré, lien réutilisé, connexion avec l'ancien et le nouveau mot de passe |                                     |
| 2     | copilote | Générer le lien de vérification à l'inscription, le modèle de jeton et le contrôleur de vérification | Inscription d'un compte test, lecture de app/mail.log, ouverture du lien, connexion refusée avant vérification puis acceptée après ; jeton réutilisé ou inexistant rejeté de |
| 2     | copilote | Bloquer l'accès tant que l'adresse n'est pas vérifiée, connexion refusée avec un message dédié tant que email_verifie_le est NULL, ajout du contrôle dans LoginController::connexion, suppression de la connexion automatique après inscription |
| 3     |copilote| Créer la table audit_log, le modèle, l'écran /admin/journal et journaliser les actions sensibles ,connexions échouées, changement de rôle, désactivation/réactivation, suppression logique et définitive ; journal 200 pour l'admin et 403 pour un employé ; filtres action/utilisateur/date et pagination testés ,ajout des codes d'action,
| 3     |copilote| Vérifier qu'aucune donnée sensible n'est journalisée | Après des connexions échouées, `ELECT * FROM audit_log : aucun mot de passe ni jeton présent ,colonnes limitées à action, cible, détails, adresse IP et date |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour la vérification d'e-mail, le code généré contenait hash('sha2560', ...) et une condition inversée if ($jeton) : un lien valide n'aurait jamais été accepté et un jeton vide aurait été traité comme valide.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 1

| Membre              | Principales contributions |
| ------------------- | ------------------------- |
| Membre 1 (ETU 3920) | Etape1 / 4                |
| Membre 2 (ETU 4161) | Etape2 / 3                |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** generation email 

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :**
Le jeton dans le lien, c'est comme une clé : celui qui l'a peut changer le mot de passe sans connaître l'ancien , et on le stocke hashé dans la base
**Points à reprendre avec l'enseignant :** verification email 
