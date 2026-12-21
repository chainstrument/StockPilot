# StockPilot

[![CI](https://github.com/chainstrument/StockPilot/actions/workflows/ci.yml/badge.svg)](https://github.com/chainstrument/StockPilot/actions/workflows/ci.yml)

> Application web de gestion de stock et de réassort multi-points de vente.
> API REST Symfony · Front Vue.js · PostgreSQL · Docker · Statistiques Python · CI/CD

---

## Contexte métier

Un distributeur approvisionne plusieurs points de vente depuis un entrepôt central. Chaque point de vente a un **seuil de réassort** par produit : quand son stock passe sous ce seuil, une **proposition de réassort** est générée automatiquement. Un gestionnaire la valide, la modifie ou la refuse.

StockPilot couvre ce cycle de bout en bout :

1. Suivi du catalogue produits et des stocks par point de vente
2. Enregistrement des mouvements (entrées, sorties, transferts, ajustements d'inventaire)
3. Calcul automatique des besoins de réassort
4. Validation des propositions et génération des transferts
5. Tableaux de bord et indicateurs (ruptures, rotation des stocks, couverture en jours)

---

## Fonctionnalités

### Catalogue
- [ ] CRUD produits (référence, EAN, libellé, catégorie, prix d'achat, prix de vente, actif/inactif)
- [ ] Catégories de produits
- [ ] Import du catalogue par fichier CSV (validation ligne par ligne, rapport d'erreurs)
- [ ] Export CSV du catalogue

### Points de vente et stocks
- [ ] CRUD points de vente (code, nom, ville, type : entrepôt ou magasin)
- [ ] Stock courant par produit et par point de vente
- [ ] Seuil de réassort et quantité cible par produit et par point de vente
- [ ] Historique des mouvements de stock (type, quantité, date, utilisateur, commentaire)
- [ ] Le stock courant est toujours égal à la somme des mouvements (pas de modification directe)

### Réassort
- [ ] Commande Symfony `app:replenishment:compute` qui calcule les propositions de réassort
- [ ] Règle : si `stock < seuil`, proposer `quantité cible - stock`, dans la limite du stock disponible en entrepôt
- [ ] Écran de validation des propositions (valider, modifier la quantité, refuser)
- [ ] La validation génère un transfert (sortie entrepôt + entrée point de vente) dans une transaction

### Tableau de bord
- [ ] Nombre de produits en rupture par point de vente
- [ ] Propositions de réassort en attente
- [ ] Top 10 des produits les plus vendus sur 30 jours
- [ ] Indicateurs calculés par le module Python (voir plus bas)

### Utilisateurs et sécurité
- [ ] Authentification JWT
- [ ] Rôles : `ROLE_ADMIN` (tout), `ROLE_MANAGER` (validation du réassort), `ROLE_VIEWER` (lecture seule)
- [ ] Journal d'audit des actions sensibles (validation de réassort, ajustement d'inventaire)

---

## Stack technique

| Couche | Technologies |
|---|---|
| Back-end | PHP 8.4, Symfony 7, Doctrine ORM, LexikJWTAuthenticationBundle |
| Front-end | Vue.js 3 (Composition API), TypeScript, Vite, Pinia, Vue Router |
| Base de données | PostgreSQL 16 |
| Statistiques | Python 3.12, psycopg, pandas |
| Infrastructure | Docker, Docker Compose, Nginx |
| Qualité | PHPUnit, PHPStan, PHP-CS-Fixer, ESLint, Vitest |
| CI/CD | GitHub Actions |

---

## Architecture

```
┌────────────────┐    HTTP/JSON     ┌──────────────────────┐
│  Front Vue.js  │ ───────────────▶ │  API Symfony (REST)  │
└────────────────┘      (JWT)       └───────────┬──────────┘
                                                │ Doctrine
                                    ┌───────────▼──────────┐
                                    │      PostgreSQL      │
                                    └───────────▲──────────┘
                                                │ SELECT + EXECUTE (fonction KPI)
                                    ┌───────────┴──────────┐
                                    │    Module Python     │
                                    │    (indicateurs)     │
                                    └──────────────────────┘
```

- L'API est **stateless** et documentée (OpenAPI via NelmioApiDocBundle).
- **Refus par défaut** : toute route de l'API exige un jeton d'accès JWT (15 minutes, gardé en mémoire par le front), sauf `/api/login`, `/api/health` et la documentation. Le jeton de renouvellement voyage dans un cookie `HttpOnly` et seule son empreinte est stockée en base.
- L'API se connecte avec le **rôle PostgreSQL `stockpilot_app`**, qui ne peut ni modifier le schéma, ni modifier ou supprimer un mouvement, un transfert ou une entrée du journal d'audit. Seules les migrations et les fixtures utilisent le propriétaire du schéma.
- Les règles de gestion essentielles sont aussi des **contraintes en base** (`CHECK`, index uniques partiels) : stock jamais négatif, signe des mouvements, un seul entrepôt actif, une seule proposition en attente par produit et magasin.
- La logique métier est dans des **services** dédiés, pas dans les contrôleurs.
- Le module Python se connecte avec un **rôle PostgreSQL dédié** qui n'a que le droit `SELECT` sur les tables métier. Il n'écrit dans aucune table directement : il enregistre ses résultats dans `kpi_snapshot` en appelant une fonction `SECURITY DEFINER`, sur laquelle il n'a que le droit `EXECUTE`.

---

## Structure du dépôt

```
stockpilot/
├── backend/                 # API Symfony
│   ├── src/
│   │   ├── Controller/
│   │   ├── Entity/
│   │   ├── Repository/
│   │   ├── Service/         # Logique métier (réassort, mouvements, import CSV)
│   │   ├── Command/         # Commandes console
│   │   └── Security/
│   ├── tests/
│   │   ├── Unit/
│   │   └── Functional/
│   └── migrations/
├── frontend/                # Application Vue.js
│   ├── src/
│   │   ├── views/
│   │   ├── components/
│   │   ├── stores/
│   │   └── api/
│   └── tests/
├── analytics/               # Module Python
│   ├── stockpilot_kpi/
│   ├── tests/
│   └── requirements.txt
├── docker/                  # Dockerfiles et config Nginx
├── docs/                    # Captures d'écran, schéma de base
├── compose.yaml
├── Makefile
├── .github/workflows/ci.yml
└── README.md
```

---

## Démarrage rapide

### Prérequis
- Docker et Docker Compose
- Make (sous Debian / Ubuntu / WSL : `sudo apt install make`)

### Installation

```bash
git clone https://github.com/chainstrument/StockPilot.git
cd StockPilot
make install    # crée .env (mot de passe PostgreSQL aléatoire), construit les images, démarre
```

Ensuite, `make up` et `make down` démarrent et arrêtent l'environnement. `make help` liste toutes les commandes.

| Service | URL |
|---|---|
| Front | http://localhost:5173 |
| API | http://localhost:8180/api |
| Documentation API | http://localhost:8180/api/doc |
| E-mails de développement (Mailpit) | http://localhost:8125 |
| PostgreSQL | `localhost:5442` (identifiants dans `.env`) |

Les ports ne sont ouverts que sur `127.0.0.1`. En cas de conflit avec un autre projet, changez-les dans `.env`.

### Comptes de démonstration

Créés par les fixtures (`make install` ou `make fixtures`), **uniquement en développement et en test** :

| Rôle | Identifiant | Rattachement |
|---|---|---|
| Administrateur | `admin@stockpilot.local` | — |
| Gestionnaire | `entrepot@stockpilot.local` | Entrepôt central |
| Gestionnaire | `magasins@stockpilot.local` | Les cinq magasins |
| Lecteur | `lecteur@stockpilot.local` | — |

Le mot de passe de démonstration est défini dans [`AppFixtures`](backend/src/DataFixtures/AppFixtures.php) et ne doit jamais être réutilisé ailleurs.

Les fixtures simulent 60 jours d'activité d'une enseigne de bricolage fictive : 82 produits, un entrepôt, cinq magasins, environ 12 000 mouvements. Toutes les données sont générées.

---

## Commandes utiles

```bash
make test           # Tous les tests
make test-back      # PHPUnit
make test-front     # Vitest
make test-analytics # pytest
make lint           # PHPStan, PHP-CS-Fixer, Oxlint, ESLint, Prettier, vue-tsc
make kpi            # Calcule les indicateurs avec le module Python
make replenish      # Lance le calcul des propositions de réassort
```

---

## Module statistiques (Python)

Le dossier `analytics/` calcule des indicateurs à partir des mouvements de stock :

| Indicateur | Définition |
|---|---|
| Taux de rupture | Part des couples produit / point de vente avec un stock à 0 |
| Rotation des stocks | Ventes sur la période / stock moyen |
| Couverture en jours | Stock actuel / ventes moyennes journalières sur 30 jours |
| Produits dormants | Produits sans vente depuis plus de 60 jours |

Les requêtes d'agrégation sont écrites en SQL PostgreSQL (fonctions de fenêtrage, CTE), puis mises en forme avec pandas.

---

## Qualité et CI/CD

À chaque push sur `main` et sur chaque pull request, le pipeline ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)) exécute :

| Étape | Back-end | Front-end | Analytics |
|---|---|---|---|
| Dépendances (avec cache) | Composer | npm | pip *(US-21)* |
| Style | PHP-CS-Fixer | Oxlint, ESLint (dont accessibilité), Prettier | — |
| Analyse statique | PHPStan niveau 8 | vue-tsc | — |
| Tests | PHPUnit, avec un PostgreSQL 16 de test | Vitest | pytest *(US-21)* |
| Build | — | Vite | — |

À venir (T-08) : audits de dépendances, détection de secrets, build des images Docker, couverture de code.

La CI doit être verte pour fusionner une pull request dans `main`.

Objectif de couverture : **80 %** sur `backend/src/Service/`.

---

## Sécurité et RGPD

- Mots de passe hachés (algorithme `auto` de Symfony)
- Aucun secret dans le dépôt : variables d'environnement uniquement, `.env` ignoré par Git
- Contrôle d'accès par rôles sur chaque route (voters Symfony)
- Validation systématique des entrées (contraintes Symfony Validator)
- **Minimisation des données** : seules les données personnelles nécessaires sont stockées (e-mail et nom des utilisateurs)
- Journal d'audit sans données personnelles superflues
- Commande `app:user:anonymize` pour anonymiser un utilisateur supprimé tout en gardant l'historique des mouvements

---

## Feuille de route

- [ ] **v0.1** : authentification, utilisateurs, catalogue, points de vente, mouvements de stock
- [ ] **v0.2** : calcul et validation du réassort, journal d'audit
- [ ] **v0.3** : tableau de bord et module Python
- [ ] **v0.4** : import/export CSV, droits RGPD (export des données, anonymisation)
- [ ] **v1.0** : CI/CD complète, en-têtes de sécurité, documentation finale

Le détail (règles de gestion, récits utilisateur, sécurité, RGPD) est dans les [spécifications fonctionnelles](docs/specs/README.md).

---
 