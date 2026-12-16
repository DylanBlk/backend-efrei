# API Infractions Formule 1

API Symfony 7.4 pour gérer les pénalités (points) et les amendes (euros) distribuées aux pilotes et aux écuries de Formule 1.

## Membres du groupe

- Dylan Hamadouche

## Prérequis

- PHP 8.2 ou plus (avec les extensions pdo_mysql, openssl, sodium)
- Composer
- MySQL 8
- OpenSSL (pour générer les clés JWT)

## Installation

1. Cloner le dépôt puis installer les dépendances :

```bash
composer install
```

2. Créer un fichier `.env.local` et y mettre l'accès à votre base MySQL :

```
DATABASE_URL="mysql://root:motdepasse@127.0.0.1:3306/f1_api?serverVersion=8.0.32&charset=utf8mb4"
APP_SECRET=une_chaine_secrete
JWT_PASSPHRASE=f1passphrase
```

3. Créer la base et les tables :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
```

4. Charger les fixtures (5 écuries, 15 pilotes, 2 utilisateurs) :

```bash
php bin/console doctrine:fixtures:load
```

5. Générer les clés JWT :

```bash
php bin/console lexik:jwt:generate-keypair
```

6. Lancer le serveur :

```bash
php -S 127.0.0.1:8000 -t public
```

ou avec la CLI Symfony : `symfony serve`

## Comptes de test

| Email        | Mot de passe | Rôle       |
|--------------|--------------|------------|
| admin@f1.fr  | admin123     | ROLE_ADMIN |
| user@f1.fr   | user123      | ROLE_USER  |

## Authentification

Toutes les routes `/api` sont protégées par JWT. Il faut d'abord récupérer un token :

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "admin@f1.fr", "password": "admin123"}'
```

Puis l'envoyer dans le header de chaque requête :

```
Authorization: Bearer <token>
```

## Routes

| Méthode | Route                                   | Rôle       | Description                                   |
|---------|-----------------------------------------|------------|-----------------------------------------------|
| POST    | /api/login                              | public     | Connexion, renvoie un token JWT               |
| GET     | /api/pilotes/titulaires                 | ROLE_USER  | Liste des pilotes titulaires avec leur écurie |
| PATCH   | /api/ecuries/{id}/pilotes/{piloteId}    | ROLE_USER  | Modifier un pilote d'une écurie               |
| GET     | /api/infractions                        | ROLE_USER  | Liste des infractions (avec filtres)          |
| POST    | /api/infractions                        | ROLE_ADMIN | Infliger une amende et/ou une pénalité        |

### Modifier un pilote d'une écurie

`PATCH /api/ecuries/1/pilotes/3`

Tous les champs sont facultatifs :

```json
{
    "prenom": "Antonio",
    "nom": "Giovinazzi",
    "pointsLicence": 12,
    "dateDebut": "2017-03-26",
    "statut": "titulaire",
    "ecurieId": 2
}
```

Règles : 3 pilotes maximum par écurie et 2 titulaires maximum.

### Infliger une infraction

`POST /api/infractions` (admin uniquement)

```json
{
    "nomCourse": "Grand Prix de Monaco",
    "description": "Dépassement sous drapeau jaune",
    "date": "2026-05-24",
    "points": 3,
    "amende": 5000,
    "piloteId": 1
}
```

- `piloteId` OU `ecurieId` (pas les deux)
- `points` et/ou `amende`
- `points` : 12 maximum, et le pilote ne peut pas dépasser 12 points d'infraction
- `date` facultative (date du jour par défaut)

Quand une infraction est ajoutée, un service retire les points de la licence du pilote. S'il a moins de 1 point, il passe en statut `suspendu`.

### Lister les infractions

`GET /api/infractions?ecurie=1&pilote=2&date=2026-05-24`

Les trois filtres sont facultatifs et peuvent être combinés :

- `ecurie` : id de l'écurie (infractions de l'écurie et de ses pilotes)
- `pilote` : id du pilote
- `date` : format AAAA-MM-JJ

## Codes HTTP

- 200 : OK
- 201 : infraction créée
- 400 : données ou paramètres invalides
- 401 : token absent ou invalide
- 403 : rôle insuffisant
- 404 : ressource introuvable
- 405 : méthode non autorisée
- 500 : erreur serveur

Les erreurs renvoient un message simple en JSON, le détail est écrit dans les logs (`var/log/`).
