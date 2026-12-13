# Gestion de flotte : réservation de véhicules

Application web en **FlightPHP** et **SQLite** pour réserver les véhicules d'une entreprise.

## Prérequis

- PHP 7.4 ou plus récent, avec les extensions `pdo_sqlite` et `sqlite3`
- Composer
- La commande `sqlite3`, pour créer la base

Sous Ubuntu ou Debian :

```bash
sudo apt install php php-sqlite3 sqlite3 composer
```

## Lancer le projet

Toutes les commandes se lancent depuis la racine du projet.

**1. Installer les dépendances**

```bash
composer install
```

**2. Créer le fichier de configuration** (seulement s'il n'existe pas déjà)

```bash
cp app/config/config_sample.php app/config/config.php
```

**3. Créer la base de données**

```bash
rm -f app/flotte.sqlite
sqlite3 app/flotte.sqlite < app/schema.sql
sqlite3 app/flotte.sqlite < app/seed.sql
```

Relance ces trois commandes pour remettre la base à zéro.

**4. Démarrer le serveur**

```bash
composer start
```

Cette commande revient à lancer `php -S localhost:8000 -t public`.

**5. Ouvrir l'application**

**http://localhost:8000**

Arrête le serveur avec `Ctrl + C`.

## Comptes de test

Le mot de passe est **`1234`** pour tous les comptes.

| Email | Rôle |
|---|---|
| admin@flotte.mg | admin |
| gestionnaire@flotte.mg | gestionnaire |
| employe@flotte.mg | employé |
| employe2@flotte.mg | employé |

Tu peux aussi créer un compte depuis la page d'inscription. Un nouveau compte a le rôle employé.

## Ce que chaque rôle peut faire

| Rôle | Actions |
|---|---|
| employé | voir les véhicules et le calendrier, réserver, annuler ou rendre ses réservations |
| gestionnaire | tout ce que fait l'employé, plus ajouter, modifier et désactiver un véhicule, et voir toutes les réservations |
| admin | tout ce que fait le gestionnaire, plus supprimer définitivement un véhicule et gérer les utilisateurs (rôle, désactivation) |

## Problèmes fréquents

- **Le port 8000 est déjà utilisé** : lance `php -S localhost:8080 -t public` et ouvre http://localhost:8080.
- **Erreur `could not find driver`** : l'extension SQLite de PHP manque. Installe-la avec `sudo apt install php-sqlite3`.
- **Erreur `unable to open database file`** : la base n'a pas été créée. Refais l'étape 3. Le dossier `app/` doit aussi être accessible en écriture.

## Documentation

La conception (tables, JWT, détection de conflit, routes) est décrite dans [docs/CONCEPTION.md](docs/CONCEPTION.md).


## Etape 4



