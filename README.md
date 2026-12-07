# API Bar

API de gestion d'un bar (boissons, commandes, personnel) avec **Symfony 8.1**, **API Platform 5** et une authentification **JWT** (LexikJWTAuthenticationBundle).

## Prérequis

- PHP 8.4 ou plus
- MySQL 8 (ou MariaDB)
- Composer

## Installation

```bash
composer install
```

Créer un fichier `.env.local` à la racine (il n'est pas versionné) :

```dotenv
DATABASE_URL="mysql://root:@127.0.0.1:3306/api_platform_bar?serverVersion=8.4.7&charset=utf8mb4"
JWT_PASSPHRASE=une_phrase_secrete_au_choix
```

Adapter l'utilisateur, le mot de passe, le port et `serverVersion` à votre serveur MySQL.

Générer les clés JWT (chiffrées avec `JWT_PASSPHRASE`) :

```bash
php bin/console lexik:jwt:generate-keypair
```

> Sous Windows, si la commande échoue avec `error:80000002`, indiquer à OpenSSL son fichier de configuration avant de la relancer :
> `$env:OPENSSL_CONF='C:\chemin\vers\php\extras\ssl\openssl.cnf'`

Créer la base et les tables :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
```

Créer le compte du patron (seul compte créé hors API) :

```bash
php bin/console app:create-patron patron patron123
```

## Authentification

```http
POST /api/login_check
Content-Type: application/json

{ "username": "patron", "password": "patron123" }
```

Réponse : `{ "token": "eyJ..." }`, valable 1 heure. Le token est ensuite envoyé sur chaque requête :

```http
Authorization: Bearer eyJ...
```

Le payload du token contient `username`, `roles`, `id` et `role`.

## Rôles

| Rôle | Création |
|---|---|
| `ROLE_PATRON` | En console (`app:create-patron`) |
| `ROLE_BARMAN` | Par le patron (`POST /api/users`) |
| `ROLE_SERVEUR` | Par le patron (`POST /api/users`) |
| Client | Toute personne non authentifiée : aucun accès à l'API |

## Routes

| Méthode | Route | Rôle | Description |
|---|---|---|---|
| POST | `/api/login_check` | Public | Obtenir un token JWT |
| GET | `/api/users` | Patron | Lister les barmans et serveurs |
| GET | `/api/users/{id}` | Patron | Afficher un barman ou serveur |
| POST | `/api/users` | Patron | Créer un barman ou serveur |
| PATCH | `/api/users/{id}` | Patron | Modifier un barman ou serveur |
| DELETE | `/api/users/{id}` | Patron | Supprimer un barman ou serveur |
| POST | `/api/media` | Barman | Uploader une photo (multipart, champ `file`) |
| GET | `/api/media/{id}` | Barman | Afficher une photo |
| GET | `/api/boissons` | Barman | Lister les boissons |
| GET | `/api/boissons/{id}` | Barman | Afficher une boisson |
| POST | `/api/boissons` | Barman | Créer une boisson |
| PATCH | `/api/boissons/{id}` | Barman | Modifier une boisson |
| DELETE | `/api/boissons/{id}` | Barman | Supprimer une boisson (et sa photo) |
| POST | `/api/commandes` | Serveur | Créer une commande |
| PATCH | `/api/commandes/{id}/boissons` | Serveur | Modifier les boissons (commande non payée) |
| PATCH | `/api/commandes/{id}/paiement` | Serveur | Enregistrer le paiement (commande non payée) |
| GET | `/api/commandes/en-cours` | Barman | Lister les commandes en cours de préparation |
| PATCH | `/api/commandes/{id}/attribution` | Barman | S'attribuer une commande en cours |
| PATCH | `/api/commandes/{id}/prete` | Barman | Passer une commande en cours à « prête » |
| GET | `/api/commandes/{id}` | Serveur, Barman | Afficher une commande |
| GET | `/api/commandes?dateCreation[after]=…&dateCreation[before]=…` | Serveur, Barman, Patron | Commandes sur une période |

Les routes `PATCH` utilisent le header `Content-Type: application/merge-patch+json`. Les actions `paiement`, `attribution` et `prete` n'ont pas de body.

Codes de retour : `401` non authentifié, `403` rôle insuffisant ou action interdite, `404` introuvable, `422` données invalides.

Documentation interactive (Swagger) : `/api/docs`.

## Exemples de body

Créer un barman ou un serveur :

```json
{ "username": "barman1", "plainPassword": "barman123", "role": "ROLE_BARMAN" }
```

Créer une boisson (la photo est l'IRI d'un Media uploadé, une photo par boisson) :

```json
{ "nom": "Mojito", "prix": 8.5, "photo": "/api/media/1" }
```

Créer une commande (la date, le statut `en_cours_de_preparation` et le serveur sont renseignés automatiquement) :

```json
{ "numeroTable": 4, "boissons": ["/api/boissons/1"] }
```

Statuts d'une commande : `en_cours_de_preparation`, `prete`, `payee`.

## Collection Postman

`postman/api_bar.postman_collection.json` contient toutes les routes. Après l'import, renseigner les variables de la collection : `baseUrl`, puis `token_patron`, `token_barman` et `token_serveur` avec les tokens obtenus au login.

## Tests

```bash
php bin/phpunit
```

Les tests utilisent la base `api_platform_bar_test` (à créer avec `php bin/console doctrine:database:create --env=test` puis `php bin/console doctrine:migrations:migrate -n --env=test`) et lisent leur configuration dans `.env.test.local` (`DATABASE_URL`, `JWT_PASSPHRASE`).
