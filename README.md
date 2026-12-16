# API Infractions F1

API Symfony 7.4. Elle gère les pénalités (points) et les amendes (euros) en Formule 1.

## Équipe

- Dylan Hamadouche
- Kamilya Mchangama

## Il faut

- PHP 8.2 ou plus
- Composer
- MySQL 8
- OpenSSL

## Installer

1. Prendre les paquets.

```bash
composer install
```

2. Créer le fichier `.env.local`. Mettre ta base dedans.

```
DATABASE_URL="mysql://root:motdepasse@127.0.0.1:3306/f1_api?serverVersion=8.0.32&charset=utf8mb4"
```

3. Créer la base et les tables.

```bash
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
```

4. Mettre les données de test : 5 écuries, 15 pilotes, 2 comptes.

```bash
php bin/console doctrine:fixtures:load
```

5. Créer les clés JWT.

```bash
php bin/console lexik:jwt:generate-keypair
```

6. Lancer le serveur.

```bash
php -S 127.0.0.1:8000 -t public
```

## Comptes

| Email       | Mot de passe | Rôle       |
|-------------|--------------|------------|
| admin@f1.fr | admin123     | ROLE_ADMIN |
| user@f1.fr  | user123      | ROLE_USER  |

## Se connecter

D'abord, prendre un token.

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "admin@f1.fr", "password": "admin123"}'
```

Ensuite, mettre le token dans chaque requête.

```
Authorization: Bearer <token>
```

## Routes

| Méthode | Route                                | Qui    | Quoi                            |
|---------|--------------------------------------|--------|---------------------------------|
| POST    | /api/login                           | tous   | Donne un token                  |
| GET     | /api/pilotes/titulaires              | connecté | Liste des titulaires + écurie |
| PATCH   | /api/ecuries/{id}/pilotes/{piloteId} | connecté | Change un pilote d'une écurie |
| GET     | /api/infractions                     | connecté | Liste des infractions         |
| POST    | /api/infractions                     | admin  | Donne une amende ou des points  |

### Changer un pilote

`PATCH /api/ecuries/1/pilotes/3`

Tous les champs sont facultatifs.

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

Une écurie a 3 pilotes au maximum, dont 2 titulaires au maximum.

### Donner une infraction

`POST /api/infractions` (admin seulement)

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

- Mettre `piloteId` OU `ecurieId`, pas les deux.
- Mettre des `points`, une `amende`, ou les deux.
- Un pilote ne peut pas dépasser 12 points d'infraction.
- Si le pilote tombe sous 1 point, il passe en `suspendu`.

### Filtrer les infractions

`GET /api/infractions?ecurie=1&pilote=2&date=2026-05-24`

- `ecurie` : id de l'écurie
- `pilote` : id du pilote
- `date` : format AAAA-MM-JJ

## Codes HTTP

| Code | Sens                      |
|------|---------------------------|
| 200  | OK                        |
| 201  | Infraction créée          |
| 400  | Données invalides         |
| 401  | Pas de token ou mauvais token |
| 403  | Pas le bon rôle           |
| 404  | Introuvable               |
| 405  | Mauvaise méthode          |
| 500  | Erreur serveur            |

L'API renvoie un message court. Le détail des erreurs va dans `var/log/`.
