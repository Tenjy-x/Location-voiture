# Suivi — TP Webservices REST avec versions

**Binôme** : 4161/3920
**Classe / promotion** : P18 B
**Dépôt Git** : https://github.com/Tenjy-x/Location-voiture.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé                         | Statut  | Temps passé (min) | Commit (hash court) |
| ------ | -------------------------------- | ------- | ----------------- | ------------------- |
| 0      | Préparation                      | Fait    | 10min             | 0cad6bd             |
| 1      | Isoler le modèle                 | Fait    |                   |                     |
| 2      | Première route API v1            | Fait    | 30min             | d68e2e1             |
| 3      | Codes HTTP et erreurs JSON       | Fait    | 15min             | 70fe192             |
| 4      | POST, PUT, DELETE                | Fait    | 1h                | 3797d74             |
| 5      | Validation et format d'erreur v1 | Fait    | 1h                | 6313465             |
| 6      | Pourquoi versionner (exercice)   | Fait    |                   | 221d576             |
| 7      | Version 2                        | Fait    |                   | 81b2f4f             |
| 8      | Dépréciation de la v1            | Fait    | 25min             | 66d8095             |
| 9      | Documentation                    | À faire |                   |                     |
| 10     | Facultatif                       | À faire |                   |                     |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
curl -i http://localhost:8000/api/v1/reservations
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:41:55 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=7956c298f2; expires=Wed, 15 Dec 2027 13:41:55 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

false

curl -i http://localhost:8000/api/v1/reservations/4
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:41:40 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=7c1a0d9b07; expires=Wed, 15 Dec 2027 13:41:40 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"id_reservation":4,"id_utilisateur":4,"date_debut":"2026-12-15 14:00:00","date_fin":"2026-12-15 18:00:00","motif":"Formation","id_statut":2,"total":50000,"date_reservation":"2026-12-11 22:39:38","date_modification":"2026-12-11 22:39:38","cle_envoi":null,"statut":"confirmee","statut_libelle":"Confirm\u00e9e","statut_couleur":"info","est_final":0,"nom":"Andriamanga","prenom":"Fara","email":"employe2@flotte.mg"}
```

### Partie 3 — 404 JSON

```
 curl -i http://localhost:8000/api/v1/reservations/99999  
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:23:03 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=506edbc84b; expires=Wed, 15 Dec 2027 14:23:03 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"Reservation introuvable"}

 curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:23:36 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=c910691ff2; expires=Wed, 15 Dec 2027 14:23:36 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"Route introuvable"}

Statut : 404
```

### Partie 4 — POST / PUT / DELETE

```
 curl -i -X POST http://localhost:8000/api/v1/reservations \
  -H "Content-Type: application/json" \
  -d '{"id_utilisateur":3,"date_debut":"2027-02-01 08:00","date_fin":"2027-02-02 17:00","motif":"Test API","vehicules":[1]}'
HTTP/1.1 201 Created
Host: localhost:8000
Date: Thu, 17 Dec 2026 09:41:16 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=075d9686f8; expires=Fri, 17 Dec 2027 15:41:16 GMT; Max-Age=31557600; path=/; HttpOnly
Location: /api/v1/reservations/11
Content-Type: application/json

{"id_reservation":11,"id_utilisateur":3,"date_debut":"2027-02-01 08:00:00","date_fin":"2027-02-02 17:00:00","motif":"Test API","id_statut":1,"total":100000,"date_reservation":"2026-12-17 12:41:16","date_modification":"2026-12-17 12:41:16","cle_envoi":null,"statut":"en_attente","statut_libelle":"En attente","statut_couleur":"warning","est_final":0,"nom":"Randria","prenom":"Eric","email":"employe@flotte.mg"}

Statut : 201
---------------------------------------------------------------
curl -i -X PUT http://localhost:8000/api/v1/reservations/11 \
  -H "Content-Type: application/json" \
  -d '{"date_debut":"2027-02-01 08:00","date_fin":"2027-02-03 17:00","motif":"Test API modifié"}'
HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 09:41:59 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=040f270e79; expires=Fri, 17 Dec 2027 15:41:59 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"id_reservation":11,"id_utilisateur":3,"date_debut":"2027-02-01 08:00:00","date_fin":"2027-02-03 17:00:00","motif":"Test API modifi\u00e9","id_statut":1,"total":150000,"date_reservation":"2026-12-17 12:41:16","date_modification":"2026-12-17 12:41:59","cle_envoi":null,"statut":"en_attente","statut_libelle":"En attente","statut_couleur":"warning","est_final":0,"nom":"Randria","prenom":"Eric","email":"employe@flotte.mg"}

Statut : 200

-----------------------------------------------------------------
 curl -i -X DELETE http://localhost:8000/api/v1/reservations/11
HTTP/1.1 204 No Content
Host: localhost:8000
Date: Thu, 17 Dec 2026 09:42:44 GMT
Connection: close
X-Powered-By: PHP/8.4.27
Set-Cookie: tracy-session=84d27b9519; expires=Fri, 17 Dec 2027 15:42:44 GMT; Max-Age=31557600; path=/; HttpOnly
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Cache-Control: no-store, no-cache, must-revalidate, max-age=0
Pragma: no-cache
Content-type: text/html; charset=UTF-8

Statut : 204
```

### Partie 5 — Validation (400)

```
curl -i -X POST http://localhost:8000/api/v1/reservations   -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
HTTP/1.1 400 Bad Request
Host: localhost:8000
Date: Thu, 17 Dec 2026 14:36:03 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=6bf866f532; expires=Fri, 17 Dec 2027 20:36:03 GMT; Max-Age=31557600; path=/; HttpOnly
Content-Type: application/json

{"erreur":"id_utilisateur : obligatoire"}

```

### Partie 7 — Liste v2 avec pagination et filtre

```
curl -i "http://localhost:8000/api/v2/reservations?page=1&limite=2&statut=annulee"
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":4,"utilisateur":"Fara Andriamanga","date_debut":"2026-12-15 14:00:00","date_fin":"2026-12-15 18:00:00","motif":"Formation","statut":"annulee","montant":{"valeur":50000,"devise":"MGA"},"date_demande":"2026-12-11 22:39:38"},{"id":3,"utilisateur":"Eric Randria","date_debut":"2026-12-15 08:00:00","date_fin":"2026-12-15 12:00:00","motif":"Rendez-vous banque","statut":"annulee","montant":{"valeur":50000,"devise":"MGA"},"date_demande":"2026-12-11 22:39:38"}],"meta":{"page":1,"limite":2,"total":5}}

curl -i "http://localhost:8000/api/v2/reservations?statut=payee"
HTTP/1.1 400 Bad Request
{"erreur":{"code":"VALIDATION","message":"Paramètre invalide","champs":{"statut":"valeurs possibles : en_attente, confirmee, terminee, annulee, refusee"}}}

curl -s -X POST http://localhost:8000/api/v2/reservations -H "Content-Type: application/json" -d '{}'
HTTP/1.1 400 Bad Request
{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{"id_utilisateur":"obligatoire","vehicules":"au moins un véhicule attendu","motif":"obligatoire (3 caractères minimum)","date_debut":"date/heure invalide","date_fin":"date/heure invalide"}}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
curl -i http://localhost:8000/api/v1/reservations | head -n 12
  % Total    % Received % Xferd  Average Speed   Time    Time     Time  Current
                                 Dload  Upload   Total   Spent    Left  Speed
  0     0    0     0    0     0      0      0 --:--:-- --:--:-- --:--:--     0HTTP/1.1 200 OK
Host: localhost:8000
Date: Thu, 17 Dec 2026 19:49:39 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: tracy-session=9a2dd6f3fe; expires=Sat, 18 Dec 2027 01:49:39 GMT; Max-Age=31557600; path=/; HttpOnly
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

```

---

## 3. Exercice de la partie 6 : classement des changements

| #   | Changement                                       | Compatible ou cassant | Justification (1 phrase)                                                                                            |
| --- | ------------------------------------------------ | --------------------- | ------------------------------------------------------------------------------------------------------------------- |
| 1   | Ajouter le champ `email`                         | Compatible            | C'est un champ en plus, un ancien client qui ne le lit pas ne voit aucune différence.                               |
| 2   | Renommer `date_cmd` en `date_commande`           | Cassant               | Un client qui lit `date_reservation` recevra `undefined`, car le champ n'existe plus sous ce nom.                   |
| 3   | Passer `montant` à un objet `{valeur, devise}`   | Cassant               | Le client attend un nombre pour `total` ; s'il fait un calcul ou un affichage, il reçoit un objet et ça casse.      |
| 4   | Ajouter le paramètre facultatif `?statut=`       | Compatible            | Il est facultatif : sans lui, la liste reste la même qu'avant, donc les anciens appels marchent toujours.           |
| 5   | Entourer la liste d'un objet `{ "data": [...] }` | Cassant               | Le client attend un tableau ; s'il fait une boucle ou `.length` sur la réponse, ça ne marche plus avec un objet.    |
| 6   | Renvoyer 404 au lieu d'une liste vide            | Cassant               | Un client qui recevait `200` et `[]` va maintenant tomber dans son cas d'erreur, alors que ce n'est pas une erreur. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**
L'API renvoie `200` avec `[]`

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que les deux contrôleurs appellent le même `ReservationModel` (`getAllReservations`, `getReservationById`, `createReservation`). Le modèle renvoie toujours les mêmes lignes brutes, c'est seulement le présentateur (`ReservationPresenterV1` ou `ReservationPresenterV2`) qui change la forme du JSON. Le SQL est écrit une seule fois, dans le modèle.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Un seul fichier : `app/models/ReservationModel.php`, dans `validerDonnees()`. La v1, la v2 et le formulaire web appellent tous cette méthode, donc la nouvelle règle s'applique partout d'un coup. La v1 affiche juste la première erreur et la v2 les affiche toutes, mais c'est la même méthode qui les trouve.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre `?statut=` (changement 5), parce qu'il est facultatif : sans lui la liste reste la même, donc les anciens clients ne voient pas de différence. On ne l'a pas fait pour garder la v1 exactement comme avant (le test de non-régression doit être identique) et pour mettre toutes les nouveautés dans la v2, ça pousse les clients à migrer.

---

## 5. Test de non-régression de la v1

| Appel testé              | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
| ------------------------ | ----------------------------------------------- | --------------------------- |
| Liste                    | oui                                             |                             |
| Un élément               | oui                                             |                             |
| Élément inexistant (404) | oui                                             |                             |
| Création                 | oui (201 + `Location`, testé à la main)         |                             |
| Validation (400)         | oui                                             |                             |
| Suppression              | oui (204, testé à la main)                      |                             |

Comparaison faite avec `app/tests/v1.sh` et les fichiers de `app/tests/reference/` (pris avant la v2) : aucune différence. La création et la suppression ne sont pas dans le script car elles changent l'id à chaque lancement, on les a testées à la main.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
| ------ | ---------- | --------------------------------------------- |
|        |            |                                               |
|        |            |                                               |
|        |            |                                               |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé)                                                              | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
| ------ | ------------- | -------------------------------------------------------------------------------------- | --------------------------------------------------- | ---------------------------------------- |
| 2      | Claude        | Me guider pour la premiere route GET                                                   | adaptée, j'ai codé moi meme                         | curl sur /api/v1/reservations            |
| 4      | Claude        | Recreer les fonctions update , delete a partir des fonctions dans l'ancien controlleur | adaptée (vrai delete au lieu d'annuler)             | curl avec DELETE , PUT                   |
| 7      | Claude        | Guider pour la v2 , ecrire le controlleur v2 et v2.sh                                  | utilisée                                            | curl v2 + diff du test v1                |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

Dans creer() de la v1 les dates etaient lues seulement avec 'Y-m-d H:i', alors que validerDonnees accepte aussi le format avec T. Avec une date comme 2027-01-10T08:00 ca donnait une erreur 500. Dans la v2 on teste les deux formats.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
| ------ | -------------------------------- | -------------------------------------- |
|        |                                  |                                        |
|        |                                  |                                        |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…
