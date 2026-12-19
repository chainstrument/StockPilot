.DEFAULT_GOAL := help
.PHONY: help env install build up urls down restart logs ps sh psql reset deps db db-roles fixtures console test test-back test-front lint lint-back lint-front cs-fix format

-include .env

COMPOSE := docker compose
PHP     := $(COMPOSE) exec php
CONSOLE := $(PHP) bin/console
NPM     := $(COMPOSE) exec frontend npm run -s

# Commande lancée avec le propriétaire du schéma (migrations, fixtures) au lieu du rôle applicatif
AS_OWNER := $(COMPOSE) exec php sh -c 'DATABASE_URL="$$DATABASE_OWNER_URL" exec "$$@"' proprietaire

help: ## Affiche cette aide
	@grep -E '^[a-z-]+:.*?## ' Makefile | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

env:
	@sh docker/env.sh

install: env build ## Installe tout : images, dépendances, base, données de démo
	$(COMPOSE) up -d --wait
	$(MAKE) deps db fixtures
	@$(MAKE) -s urls

build: env ## Construit les images Docker
	$(COMPOSE) build --pull

up: env ## Démarre l'environnement
	$(COMPOSE) up -d --wait
	@$(MAKE) -s urls

urls:
	@echo ""
	@echo "  Front        http://localhost:$(FRONT_PORT)"
	@echo "  API          http://localhost:$(API_PORT)/api/health"
	@echo "  Doc API      http://localhost:$(API_PORT)/api/doc"
	@echo "  E-mails      http://localhost:$(MAILPIT_PORT)"
	@echo "  PostgreSQL   localhost:$(POSTGRES_PORT) (identifiants dans .env)"

down: ## Arrête l'environnement (les données sont conservées)
	$(COMPOSE) down

restart: down up ## Redémarre l'environnement

logs: ## Affiche les journaux en continu
	$(COMPOSE) logs -f

ps: ## Liste les conteneurs
	$(COMPOSE) ps

sh: ## Ouvre un shell dans le conteneur PHP
	$(COMPOSE) exec php sh

psql: ## Ouvre une console PostgreSQL
	$(COMPOSE) exec database psql -U $(POSTGRES_USER) $(POSTGRES_DB)

reset: ## Supprime la base locale et réinstalle tout
	@read -p "La base de données locale sera supprimée. Continuer ? [o/N] " r && [ "$$r" = o ]
	$(COMPOSE) down -v
	$(MAKE) install

deps: ## Installe les dépendances Composer
	$(PHP) composer install --no-interaction

db: ## Crée la base, le rôle applicatif, et applique les migrations
	$(AS_OWNER) bin/console doctrine:database:create --if-not-exists
	@$(MAKE) -s db-roles BASE=$(POSTGRES_DB)
	$(AS_OWNER) bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

db-roles:
	$(COMPOSE) exec -T database psql -q -v ON_ERROR_STOP=1 -v app_password='$(POSTGRES_APP_PASSWORD)' \
		-U $(POSTGRES_USER) -d $(BASE) < docker/postgres/roles.sql

fixtures: ## Recharge les données de démonstration (efface les données existantes)
	$(AS_OWNER) bin/console doctrine:fixtures:load --no-interaction

console: ## Lance une commande Symfony : make console c="debug:router"
	$(CONSOLE) $(c)

test: test-back test-front ## Lance tous les tests

test-back: ## Lance les tests PHPUnit (base de test à jour, rôle applicatif)
	$(AS_OWNER) bin/console doctrine:database:create --env=test --if-not-exists -q
	@$(MAKE) -s db-roles BASE=$(POSTGRES_DB)_test
	$(AS_OWNER) bin/console doctrine:migrations:migrate --env=test --no-interaction --allow-no-migration -q
	$(PHP) bin/phpunit

test-front: ## Lance les tests Vitest
	$(NPM) test

lint: lint-back lint-front ## Lance l'analyse statique

lint-back: ## PHPStan et PHP-CS-Fixer (vérification seule)
	$(CONSOLE) cache:warmup --env=dev -q
	$(PHP) vendor/bin/phpstan analyse --memory-limit=512M
	$(PHP) vendor/bin/php-cs-fixer fix --dry-run --diff

lint-front: ## Oxlint, ESLint, Prettier et vérification des types
	$(NPM) check:lint
	$(NPM) check:format
	$(NPM) type-check

cs-fix: ## Corrige le style du code PHP
	$(PHP) vendor/bin/php-cs-fixer fix

format: ## Corrige le style du code front (Prettier)
	$(NPM) format
