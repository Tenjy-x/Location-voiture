# Besoins fondamentaux

## Authentification
- inscription 
- Mot de passe Oublie
- Limite de tentatives
- Verification de l'adresse e-mail 

## Autorisation 
- 

## Navigation 
- Fil d'Ariane 
- Menu principal 
- Menu different pour tous les roles


## Liste
- Carte (tableau de bord)
- Ne pas charger d'un seul coup 

## Detail 
- 

## Formulaire
- Double envoi du formulaire 

## Suppression 
- Confirmation 
- Suppression logique
- Suppression definitive
- Corbeille 
- Journal de l'action 

## Tableau de bord
- 

## Profil et parametres
- Information personnelles
- Changement de mot de passe
- Preferences
- Langue
- Notifications

### Validation reservation cote admin ou Gestionnaire

---

# Vérification (comparaison avec le PDF)

## Oubliés (pas encore dans la liste ci-dessus)

### Tableau de bord (besoin 8) : rien n'existe encore
La section « Tableau de bord » est vide alors qu'il n'y a aucune page de ce genre :
- Indicateurs clés (ex : nb de véhicules disponibles, réservations du jour, véhicules en maintenance)
- Graphiques
- Période choisie
- Alertes (ex : véhicule pas rendu après la date de fin)
- Raccourcis vers les actions
- Pièges : trop d'indicateurs, chiffres sans date, totaux différents de ceux des listes

### Retour utilisateur (besoin 10) : section absente du todo
- Indicateur de chargement (ex : bouton « Envoi en cours… » ; ça règle aussi le double envoi)
- Notifications
- Piège « erreur technique affichée telle quelle » : en dev, Tracy affiche la pile d'erreur, et une erreur SQL n'est pas attrapée → il faut une page d'erreur propre (500)
- Piège « couleur seule pour signaler » : dans le calendrier, mes réservations / celles des autres ne se distinguent que par la couleur (bleu / gris)

### Navigation
- Menu différent pour le gestionnaire : il n'a aucun lien à lui dans le menu (seulement le bouton « Ajouter un véhicule » dans la liste) ; il n'a pas de page « toutes les réservations »
- Page d'accueil : `/` redirige juste vers `/vehicules` (pas une vraie page d'accueil)

### Liste
- Piège « filtres perdus au retour » : sur la fiche véhicule, « Retour à la liste » renvoie vers `/vehicules` sans les filtres, le tri ni la page
- « Ne pas charger d'un seul coup » : à faire aussi pour « Mes réservations » et « Utilisateurs » (pas de pagination, tout est chargé)

### Détail
- Piège « données sensibles exposées » : sur la fiche véhicule, un employé voit le nom des collègues qui ont réservé (réservations à venir + historique). À masquer pour les employés ?

### Suppression
- Il n'y a aucune suppression de véhicule pour l'instant (ni bouton, ni route)
- Désactiver un utilisateur : la colonne `est_actif` existe mais aucune page ne permet de la changer
- Pièges à prévoir : données liées orphelines (véhicule supprimé avec des réservations à venir), suppression sans contrôle de droit

### Autres petits points
- Déconnexion par un simple lien GET (`/logout`) : mieux en POST
- Les messages passent dans l'URL (`?msg=...`) : n'importe qui peut fabriquer un faux message de succès avec un lien

## Notés dans le todo, mais déjà présents dans l'application

- **Menu principal** : existe déjà (barre du haut dans `Modal.php` : Calendrier, Véhicules, Mes réservations, Utilisateurs pour l'admin)
- **Menu différent pour tous les rôles** : fait en partie (l'admin a « Utilisateurs »), il manque seulement la partie gestionnaire (voir plus haut)
- **Carte (tableau de bord)** : dans le PDF, « Tableau ou cartes » veut dire *afficher la liste sous forme de tableau OU de cartes*. La liste des véhicules est déjà un tableau → rien à faire. Le tableau de bord est un besoin à part (besoin 8, voir plus haut)
- **Ne pas charger d'un seul coup** : déjà fait pour la liste des véhicules (pagination SQL `LIMIT / OFFSET`, 5 par page)
- **Confirmation** (suppression) : déjà fait pour l'annulation d'une réservation (`confirm()`), il restera à le faire pour la future suppression de véhicule
- **Double envoi du formulaire** : le bouton n'est pas bloqué (donc c'est bien à faire), mais le serveur refuse déjà le doublon : une 2ᵉ réservation identique donne un conflit, et un 2ᵉ véhicule avec la même immatriculation est refusé

## Vérifiés : déjà OK (rien à faire)

- Authentification : connexion / déconnexion, JWT avec expiration, mot de passe haché, message d'erreur vague, secret JWT dans `config.php`, jeton invalidé à la déconnexion
- Autorisation : rôles, pages protégées (`Auth::exiger`), droits par action, propriété des données (on ne peut annuler / rendre que ses réservations), rôle relu en base
- Navigation : une adresse par écran, page 404, filtres gardés dans l'URL
- Liste : tableau, tri par colonne (en SQL), recherche, filtres, pagination, message si liste vide
- Détail : infos, données liées, historique, actions selon le rôle, retour vers la liste, 404 si id inexistant, pas de N+1
- Formulaire : champs typés, validation serveur, messages d'erreur par champ, valeurs par défaut, annuler / enregistrer, saisie conservée après une erreur
