# Ludothèque

Projet d'exemple du module **« Automatisation de la chaîne de production »** (BUT Informatique, 2e année).

Ce dépôt sert de support au cours (démonstration en direct), aux TD (vous le forkez et complétez sa chaîne) et d'exemple de référence pour les TP. L'application est volontairement simple : **ce qui compte, c'est la chaîne d'intégration et de livraison continues qui l'entoure.**

L'historique Git raconte la construction du projet étape par étape : parcourez-le avec `git log --oneline --reverse`.

## L'application

Un catalogue de jeux de société, sans authentification :

- la liste des jeux, avec un filtre par nombre de joueurs ;
- le détail d'un jeu, avec sa note moyenne et ses avis ;
- la création et la modification d'un jeu ;
- l'ajout d'un avis sur la page de détail.

| Dossier | Contenu |
|---|---|
| `src/Entity` | Les entités Doctrine : `Category`, `Game`, `Review` |
| `src/Service` | La logique métier, sans dépendance à Doctrine : `RatingCalculator`, `DurationFormatter` |
| `src/Controller`, `src/Form`, `templates` | Les pages (Symfony Form et Twig) |
| `src/DataFixtures` | Les données d'exemple |
| `tests/Unit` | Les tests unitaires de la logique métier |
| `tests/Functional` | Les tests fonctionnels des pages, sur une vraie base MySQL |
| `.github/workflows/ci.yml` | La chaîne CI/CD |

Stack : PHP 8.2, Symfony 7.4 LTS, MySQL 8.4, Doctrine, Twig, AssetMapper (pas de Node), PHPUnit, PHPStan, PHP-CS-Fixer, FrankenPHP.

## Installation

### Avec Docker

Prérequis : Docker et Docker Compose.

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app bin/console doctrine:database:create --if-not-exists
docker compose exec app bin/console doctrine:migrations:migrate --no-interaction
docker compose exec app bin/console doctrine:fixtures:load --no-interaction
```

L'application répond sur <http://localhost:8000>. Si le port 8000 est déjà pris, lancez `APP_PORT=8001 docker compose up -d`.

Les commandes des sections suivantes se lancent alors dans le conteneur : `docker compose exec app composer qa`.

### Sans Docker

Prérequis : PHP 8.2 ou plus récent (avec l'extension `pdo_mysql`, et `pcov` pour la couverture de code), [Composer](https://getcomposer.org) et un serveur MySQL 8.

Par défaut, l'application se connecte à MySQL sur `127.0.0.1:3306` avec l'utilisateur `root` et le mot de passe `root` (voir `DATABASE_URL` dans `.env`). Si vos identifiants sont différents, créez un fichier `.env.local` (jamais commité) :

```dotenv
DATABASE_URL="mysql://utilisateur:motdepasse@127.0.0.1:3306/ludotheque?serverVersion=8.4.0&charset=utf8mb4"
```

Puis :

```bash
composer install
bin/console doctrine:database:create --if-not-exists
bin/console doctrine:migrations:migrate --no-interaction
bin/console doctrine:fixtures:load --no-interaction
```

Lancez le serveur avec la [CLI Symfony](https://symfony.com/download) (`symfony serve`) ou avec le serveur intégré de PHP :

```bash
php -S localhost:8000 -t public
```

## Commandes utiles

| Commande | Rôle |
|---|---|
| `composer cs` | Vérifie le style du code (PHP-CS-Fixer, sans rien modifier) |
| `composer cs-fix` | Corrige le style du code |
| `composer stan` | Analyse statique (PHPStan, niveau 6) |
| `composer lint` | Vérifie les gabarits Twig, le YAML, le conteneur de services et le mapping Doctrine |
| `composer test` | Lance les tests (PHPUnit) |
| `composer qa` | Lance toutes les vérifications, comme la CI |
| `bin/console doctrine:fixtures:load` | Recharge les données d'exemple |

### Préparer la base de test

Les tests fonctionnels utilisent une base MySQL dédiée, `ludotheque_test` : Doctrine ajoute le suffixe `_test` au nom de la base en environnement de test. Pour la créer :

```bash
bin/console doctrine:database:create --env=test --if-not-exists
bin/console doctrine:migrations:migrate --env=test --no-interaction
bin/console doctrine:fixtures:load --env=test --no-interaction
```

Chaque test s'exécute dans une transaction annulée à la fin ([dama/doctrine-test-bundle](https://github.com/dmaicher/doctrine-test-bundle)) : la base reste identique d'un test à l'autre.

Pour mesurer la couverture de code : `composer test -- --coverage-text`.

## La chaîne CI/CD

Le workflow `.github/workflows/ci.yml` se déclenche à chaque pull request et à chaque push sur `main`.

```mermaid
flowchart LR
    declencheur{{"Pull request<br>ou push sur main"}}
    declencheur --> qualite["qualite<br>style, PHPStan, lints"]
    declencheur --> tests["tests<br>PHPUnit + MySQL"]
    declencheur --> securite["securite<br>composer audit"]
    qualite --> image["image<br>docker build"]
    tests --> image
    securite --> image
    image -- "pull request" --> construite["Image construite,<br>non publiée"]
    image -- "push sur main" --> publiee[("Image publiée sur GHCR<br>tags latest et SHA court")]
```

Les trois premiers jobs tournent en parallèle. Le job `image` attend qu'ils aient tous réussi : on ne construit jamais l'image d'un code qui ne passe pas les vérifications.

### Ce que fait chaque job

- **`qualite`** installe PHP et les dépendances, puis vérifie `composer.json`, le style du code (PHP-CS-Fixer), l'analyse statique (PHPStan) et la configuration Symfony (lints). Il ne lance pas l'application.
- **`tests`** démarre une base MySQL 8.4 dans un *service container*, crée la base de test, applique les migrations, charge les fixtures, puis lance PHPUnit avec mesure de la couverture. Le rapport de couverture (Clover) est publié en artefact.
- **`securite`** compare les versions de `composer.lock` à la base des failles connues (`composer audit`).
- **`image`** construit l'image Docker de production (étape `prod` du `Dockerfile`). Sur `main`, il la publie sur GitHub Container Registry avec les tags `latest` et le SHA court du commit. En pull request, l'image est seulement construite, pour vérifier que le `Dockerfile` fonctionne.

Chaque semaine, Dependabot (`.github/dependabot.yml`) propose des pull requests pour mettre à jour les dépendances Composer, les actions GitHub et les images Docker.

### Lancer l'image publiée

```bash
docker run -p 8080:8080 \
  -e APP_SECRET=un-secret-aleatoire \
  -e DATABASE_URL="mysql://utilisateur:motdepasse@hote:3306/ludotheque?serverVersion=8.4.0&charset=utf8mb4" \
  ghcr.io/b0ulzy/but-info-automatisation:latest
```

## Branches pédagogiques

| Branche | Contenu |
|---|---|
| `main` | Le projet complet avec sa chaîne CI/CD (corrigé du TD 1). |
| `td1/depart` | Point de départ du TD 1 : aucun workflow. |
| `td2/depart` | Point de départ du TD 2 : CI sans job image. |
| `td2/corrige` | Corrigé du TD 2 : image, test de fumée, Trivy, publication. |
| `demo/test-casse` | Démonstration du CM : un test unitaire échoue. |
