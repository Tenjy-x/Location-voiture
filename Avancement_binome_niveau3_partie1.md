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
| 2   | Vérification de l'adresse e-mail                   | À faire  | …           |
| 3   | Journal des actions sensibles                      | À faire  | …           |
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

| Fonction                                                            | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | ---- | -------------------------------------- |
<<<<<<< HEAD
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x]  | …    | …                                      |
| Lien de vérification envoyé à l'inscription                         | [ ]  | …    | …                                      |
=======
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [X]  | 4161   | …                                      |
| Lien de vérification envoyé à l'inscription                         | [X]  | 4161    | …                                      |
>>>>>>> 2073833b3ef07600cfba908b95bfe067b140a354
| Renvoi possible du lien                                             | [ ]  | …    | …                                      |
| Accès limité tant que l'adresse n'est pas vérifiée                  | [X]  | 4161    | …                                      |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ]  | …    | …                                      |
| Ancienne adresse conservée jusqu'à la confirmation                  | [ ]  | …    | …                                      |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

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
| Accès au journal avec un compte non administrateur    | Refus (403)                              | …                                                                                                                 |
| Changement de statut non autorisé par un utilisateur  | Refus                                    | Un employé qui valide ou refuse une demande reçoit une 403. Annuler la réservation d'un autre donne aussi une 403 |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée)                                                              | Vérification effectuée                                                                                                            | Modifications apportées au résultat |
| ----- | ------------- | ------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------- |
| 1     | Claude        | Créer la page de demande de réinitialisation du mot de passe                         | Page ouverte dans le navigateur,                                                                                                  | …                                   |
| 1     | Claude        | Générer un jeton aléatoire stocké avec une date d'expiration                         |                                                                                                                                   |                                     |
| 1     | Claude        | Envoi du lien de reinitialisation                                                    | Lecture de app/log/mail                                                                                                           |                                     |
| 1     | Claude        | créer la page de saisie du nouveau mot de passe, puis rendre le jeton à usage unique | lien valide, faux jeton, confirmation différente, lien expiré, lien réutilisé, connexion avec l'ancien et le nouveau mot de passe |                                     |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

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
