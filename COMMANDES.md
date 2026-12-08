# Commandes du projet

Depuis la racine du dépôt :

```bash
cd bibliotheque
```

## Préparer et lancer l’application

À faire une fois si les fichiers de configuration locaux n’existent pas :

```bash
[ -f app/config/config.php ] || cp app/config/config_sample.php app/config/config.php
[ -f .env ] || cp .env.example .env
composer install
```

Avec SQLite (configuration par défaut), créer le schéma et charger les données
de démonstration :

```bash
php runway migrate
```

Puis démarrer le serveur :

```bash
composer start
```

L’application est disponible sur `http://localhost:8000`.

## Utiliser MySQL

Créer la base de données, puis renseigner `DB_DRIVER=mysql`, `DB_HOST`,
`DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `.env`. Appliquer ensuite
les migrations et démarrer comme ci-dessus :

```bash
php runway migrate
composer start
```

## Import SQL manuel (alternative aux migrations)

N’utiliser qu’une de ces commandes sur une base vide; ne pas lancer ensuite
`php runway migrate` sur la même base.

```bash
# SQLite
sqlite3 database.sqlite < ../table_sqlite.sql

# MySQL
mysql -u NOM_UTILISATEUR -p NOM_BASE < ../table.sql
```

## Vérifier le projet

```bash
composer test
composer analyse
```

Les scripts de données ne créent aucun compte ni mot de passe par défaut.
