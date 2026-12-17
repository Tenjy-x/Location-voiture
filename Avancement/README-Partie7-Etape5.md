# Partie 7 — Étape 5 : le contrôleur v2

Fichiers concernés :

- `app/api/v2/ReservationControllerV2.php` (nouveau)
- `app/api/routes.php` (ajout du groupe `/api/v2`)

---

## 1. Le rôle du contrôleur v2

Le contrôleur ne fait aucun SQL. Pour chaque requête il fait toujours la même chose :

```
requête du client
   → 1. lire ce que le client demande (URL ou corps JSON)
   → 2. demander les données au MODÈLE (le même que la v1 et le site)
   → 3. les mettre en forme avec le PRÉSENTATEUR v2
   → 4. répondre : { "data": ..., "meta": ... }  ou  erreurV2(...)
```

C'est pour ça que la v1 et la v2 peuvent avoir deux formats différents sans dupliquer le SQL :
le modèle est partagé, seul le présentateur change.

```
GET /api/v1/reservations → ReservationControllerV1 → ReservationModel → PresenterV1 → JSON v1
GET /api/v2/reservations → ReservationControllerV2 → ReservationModel → PresenterV2 → JSON v2
```

---

## 2. Le haut du fichier

```php
namespace app\api\v2;

use app\models\ReservationModel;
use app\models\UtilisateurModel;
use app\models\VehiculeModel;
use app\api\Reponse;
use DateTime;
use Flight;
```

- Le namespace suit le dossier : `app/api/v2/` → `app\api\v2`. Sinon l'autoload ne trouve pas la classe.
- Toute classe qui vient d'ailleurs a besoin de son `use`, même `DateTime` et `Flight`.
  Sans ça : `Class "app\api\v2\DateTime" not found`.
- `ReservationPresenterV2` n'a pas besoin de `use` : il est dans le même namespace.

---

## 3. `lister()` — changements 1, 4 et 5 du cahier

Route : `GET /api/v2/reservations?page=1&limite=10&statut=annulee`

### a) Lire les paramètres de l'URL

```php
$q = Flight::request()->query;
$page     = max(1, (int) ($q['page'] ?? 1));
$limite   = min(100, max(1, (int) ($q['limite'] ?? 10)));
$decalage = ($page - 1) * $limite;
$statut   = $q['statut'] ?? null;
```

| Morceau | Rôle |
|---|---|
| `$q['page'] ?? 1` | la valeur donnée, sinon 1 par défaut |
| `(int)` | force un nombre (`"abc"` → 0) |
| `max(1, ...)` | jamais en dessous de 1 (page 0 ou -5 → page 1) |
| `min(100, ...)` | jamais plus de 100 lignes d'un coup (protège le serveur) |
| `$decalage` | combien de lignes on saute |

| page | limite | décalage | lignes renvoyées |
|---|---|---|---|
| 1 | 10 | 0 | 1 à 10 |
| 2 | 10 | 10 | 11 à 20 |
| 3 | 10 | 20 | 21 à 30 |

### b) Vérifier le statut

```php
$codes = array_column($reservationModel->getStatuts(), 'code');
if ($statut !== null && !in_array($statut, $codes, true)) {
    Reponse::erreurV2('VALIDATION', 'Paramètre invalide', 400, ['statut' => 'valeurs possibles : ...']);
    return;
}
```

- `getStatuts()` lit les statuts dans la base ; `array_column(..., 'code')` garde juste les codes.
- Sans ce contrôle, `?statut=payee` donnerait une liste vide : le client croirait qu'il n'y a
  rien alors qu'il s'est trompé de mot. Avec, il reçoit un 400 qui lui dit les bonnes valeurs.

### c) Demander au modèle

```php
$liste = $reservationModel->getAllReservations(false, $statut, $limite, $decalage);
$total = $reservationModel->compterToutes($statut);
```

- Ce sont les paramètres ajoutés à l'étape 1 (changement compatible : la v1 et le site
  appellent toujours `getAllReservations()` sans eux).
- Deux requêtes : `$liste` = une page (ex. 2 lignes), `$total` = toutes (ex. 5), sans la limite.

### d) Répondre avec l'enveloppe

```php
Reponse::ok([
    'data' => array_map([ReservationPresenterV2::class, 'presenter'], $liste),
    'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
]);
```

- `array_map` passe chaque réservation dans le présentateur v2.
- `meta` permet au client de calculer le nombre de pages : 5 au total, limite 2 → 3 pages.

---

## 4. `lire($id)` — une seule réservation

Route : `GET /api/v2/reservations/@id:[0-9]+`

```php
if (!$reservation) {
    Reponse::erreurV2('INTROUVABLE', 'Reservation introuvable', 404);
    return;
}
Reponse::ok(['data' => ReservationPresenterV2::presenter($reservation)]);
```

- Même logique que la v1, mais erreur au format v2 et réponse dans `data`.
- `data` aussi pour un seul élément : le client lit toujours `reponse.data`.

---

## 5. `creer()` — changement 6 (erreurs détaillées)

Route : `POST /api/v2/reservations`

Les étapes, dans l'ordre (à chaque erreur on répond et on s'arrête avec `return`) :

| Ordre | Vérification | Si ça échoue |
|---|---|---|
| 1 | le corps est du JSON | 400 `JSON_INVALIDE` |
| 2 | `ReservationModel::validerDonnees($data, 'create')` | 400 `VALIDATION` + **toutes** les erreurs dans `champs` |
| 3 | l'utilisateur existe | 400 `VALIDATION` (`id_utilisateur`) |
| 4 | chaque véhicule existe et n'est pas en maintenance | 400 `INDISPONIBLE` |
| 5 | chaque véhicule est libre sur ces dates (`getConflits`) | 400 `INDISPONIBLE` |
| 6 | création avec `createReservation(...)` | — |
| 7 | en-tête `Location` + réponse `201` dans `data` | — |

### La vraie différence avec la v1

```php
// v1 : une seule erreur, en texte
$champ = array_key_first($erreurs);
Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);

// v2 : toutes les erreurs, rangées par champ
Reponse::erreurV2('VALIDATION', 'Données invalides', 400, $erreurs);
```

C'est la **même méthode du modèle** (`validerDonnees`, faite à la Partie 5) qui trouve les erreurs.
Si une règle change, on la change une seule fois dans le modèle, et la v1, la v2 et le site en profitent.

### Pourquoi on vérifie l'utilisateur (ce que la v1 ne fait pas)

Les clés étrangères sont activées (`PRAGMA foreign_keys = ON`). Avec un `id_utilisateur` qui n'existe
pas, l'`INSERT` planterait en **500**. En v2 on renvoie un **400** propre qui dit quel champ est faux.

### Les dates : `lireDate()`

```php
$date = DateTime::createFromFormat('Y-m-d H:i', $texte) ?: DateTime::createFromFormat('Y-m-d\TH:i', $texte);
```

- `validerDonnees` accepte deux formats : `2031-01-01 08:00` et `2031-01-01T08:00`.
- `?:` veut dire « si le premier échoue, essaie le second ».
- **Bug connu de la v1** : elle ne relit qu'avec `'Y-m-d H:i'`. Une date avec `T` passe la
  validation puis plante en 500. On ne le corrige pas dans la v1 (ça changerait son comportement),
  mais la v2 le gère.

---

## 6. Les routes (`app/api/routes.php`)

```php
use app\api\v2\ReservationControllerV2;

Flight::group('/api/v2', function () {
    Flight::route('GET /reservations', [ReservationControllerV2::class, 'lister']);
    Flight::route('GET /reservations/@id:[0-9]+', [ReservationControllerV2::class, 'lire']);
    Flight::route('POST /reservations', [ReservationControllerV2::class, 'creer']);
});
```

Les groupes `/api/v1` et `/api/v2` vivent côte à côte : c'est la **cohabitation** des versions.
`@id:[0-9]+` : un id non numérique (`/abc`) tombe dans le 404 JSON au lieu d'une erreur 500.

---

## 7. Les codes d'erreur v2

| Code | HTTP | Quand |
|---|---|---|
| `JSON_INVALIDE` | 400 | le corps n'est pas du JSON |
| `VALIDATION` | 400 | données invalides, ou `?statut=` inconnu |
| `INDISPONIBLE` | 400 | véhicule absent, en maintenance ou déjà réservé |
| `INTROUVABLE` | 404 | la réservation n'existe pas |

---

## 8. Tests effectués (base du 17/12/2026 : 9 réservations dont 5 annulées)

| Appel | Résultat |
|---|---|
| `GET /api/v2/reservations` | 200, `data` + `meta` `{page:1, limite:10, total:9}` |
| `?statut=annulee&limite=2` | 200, 2 réservations, `total: 5` |
| `?statut=annulee&limite=2&page=3` | 200, 1 réservation (la 5e) |
| `?statut=annulee&limite=2&page=4` | 200, `data: []`, `total: 5` |
| `?statut=payee` | 400 `VALIDATION`, `champs.statut` donne les valeurs possibles |
| `GET /reservations/1` | 200, `{data: {id:1, montant:{valeur:50000, devise:"MGA"}, ...}}` |
| `GET /reservations/99999` | 404 `INTROUVABLE`, `champs: {}` |
| `POST` corps `pas du json` | 400 `JSON_INVALIDE` |
| `POST` corps `{}` | 400 `VALIDATION`, 5 champs en erreur d'un coup |
| `POST` utilisateur 999 | 400 `VALIDATION`, `id_utilisateur: utilisateur introuvable` |
| `POST` valide (date avec `T`) | 201, `Location: /api/v2/reservations/12` |
| `POST` même véhicule, même créneau | 400 `INDISPONIBLE`, `1001 TBA est déjà réservé sur ces dates` |
| `tests/v1.sh` + `diff` avec la référence | aucune différence : la v1 n'a pas bougé |

La réservation de test n°12 a été supprimée après le test (DELETE v1, réponse 204).

Pour relancer les tests toi-même :

```bash
curl -s "http://localhost:8000/api/v2/reservations?statut=annulee&limite=2"
curl -s  http://localhost:8000/api/v2/reservations/1
curl -i "http://localhost:8000/api/v2/reservations?statut=payee"
curl -s -X POST http://localhost:8000/api/v2/reservations -H "Content-Type: application/json" -d '{}'
bash app/tests/v1.sh; for f in app/tests/reference/*; do diff -q "$f" "/tmp/$(basename $f)"; done; echo "fin"
```

---

## 9. Ce qui reste pour finir la Partie 7

1. Remplir `app/tests/v2.sh` avec les appels ci-dessus (même principe que `v1.sh`).
2. Répondre aux 3 questions du TP dans `Suivi-TP-Webservice.md`.
3. Coller la preuve « Partie 7 » (liste avec `page`, `limite`, `statut`) dans le suivi.
4. Commit : `git commit -m "feat(api): version 2"`.
