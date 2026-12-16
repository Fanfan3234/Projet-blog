# MySymfonyApp — TP Symfony 8 (IUT de Calais)
Projet réalisé dans le cadre de mes cours, le but était d'y apprendre à developper un blog avec ses différentes possibilités via Symfony avec une architecture CRUD. Le projet a été relié à une bdd postgresql hébergée sur docker durant sa réalisation (Non diffusée par souci de confidentialité.).


Application web de publication développée avec **Symfony 8.1**, **PHP 8.4**, **Doctrine ORM**, **Bootstrap 5.3** et **Docker (FrankenPHP)**.

## Prérequis

- Docker Desktop ou Docker Engine + Docker Compose v2.10+

## Installation et démarrage

1. **Construire et démarrer les conteneurs :**
   ```bash
   docker compose build --pull
   docker compose up --wait
   ```

2. **Appliquer les migrations de la base de données :**
   ```bash
   docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
   ```

3. **Accéder à l'application :**
   - Ouvrir `https://localhost` (ou `http://localhost`) dans le navigateur et accepter le certificat TLS local si demandé.

4. **Arrêter les conteneurs :**
   ```bash
   docker compose down --remove-orphans
   ```

## Restaurer la base de données fournie

Pour importer directement les données de démonstration (articles, catégories, commentaires, comptes) au lieu de partir d'une base vide :

```bash
docker compose exec -T database psql -U app -d app < database_dump.sql


## Comptes et gestion des rôles

L'application gère une hiérarchie de rôles (`ROLE_USER`, `ROLE_ARTICLE_ADMIN`, `ROLE_COMM_ADMIN`, `ROLE_ADMIN`, `ROLE_SUPER_ADMIN`).

- **Accès Super Administrateur (démonstration) :**
  Inscrivez un utilisateur via `/register` avec l'adresse **`admin@test.fr`**. Ce compte reçoit automatiquement le rôle `ROLE_SUPER_ADMIN` afin de pouvoir accéder à `/admin/users` et attribuer les rôles aux autres utilisateurs inscrits.

## Fonctionnalités et routes principales

- **Accueil (`/`, `/home`) :** Aperçu des 3 derniers articles publiés.
- **Articles (`/article/list`, `/article/new`, `/article/show/{id}`, `/article/edit/{id}`) :** Consultation publique des articles publiés, création (utilisateurs connectés) et suppression sécurisée en `POST` + CSRF (`ROLE_ARTICLE_ADMIN`).
- **Commentaires :** Ajout de commentaires sur les fiches articles et affichage des commentaires publiés.
- **Espace membre (`/register`, `/login`, `/profile`, `/logout`) :** Inscription, connexion, modification de l'email/mot de passe et suppression du compte.
- **Administration (`/admin/users`, `/admin/articles`, `/admin/comments`) :** Gestion des utilisateurs/rôles, gestion des articles et modération (publication/dépublication/suppression) des commentaires.

## Fonctionnalités bonus

- **Recherche d'articles :** Barre de recherche dans la navbar filtrant les articles publiés par titre ou contenu via `QueryBuilder`.
- **Catégories (`/admin/categories`) :** Entité `Category` liée aux articles (`ManyToOne`), CRUD complet réservé à `ROLE_ARTICLE_ADMIN` et sélection dans le formulaire d'article.
- **Illustrations d'articles :** Upload d'image (validation format/taille, renommage sécurisé dans `public/uploads/articles/`) avec affichage sur l'accueil, la liste et la fiche détail.

