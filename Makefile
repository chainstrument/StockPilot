.DEFAULT_GOAL := help
.PHONY: help install build up urls down restart logs ps sh psql reset deps db console test test-back test-front lint lint-back lint-front cs-fix format

-include .env

COMPOSE := docker compose
PHP     := $(COMPOSE) exec php
CONSOLE := $(PHP) bin/console
NPM     := $(COMPOSE) exec frontend npm run -s

help: ## Affiche cette aide
	@grep -E '^[a-z-]+:.*?## ' Makefile | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

.env:
	@sed -e "s/^HOST_UID=.*/HOST_UID=$$(id -u)/" \
	     -e "s/^HOST_GID=.*/HOST_GID=$$(id -g)/" \
	     -e "s/^POSTGRES_PASSWORD=.*/POSTGRES_PASSWORD=$$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')/" \
	     .env.dist > .env
	@echo ".env créé, avec un mot de passe PostgreSQL aléatoire."

install: .env build ## Installe tout : .env, images, dépendances, base de données
	$(COMPOSE) up -d --wait
	$(MAKE) deps db
	@$(MAKE) -s urls

build: .env ## Construit les images Docker
	$(COMPOSE) build --pull

up: .env ## Démarre l'environnement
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

db: ## Crée la base et applique les migrations
	$(CONSOLE) doctrine:database:create --if-not-exists
	$(CONSOLE) doctrine:migrations:migrate --no-interaction --allow-no-migration

console: ## Lance une commande Symfony : make console c="debug:router"
	$(CONSOLE) $(c)

test: test-back test-front ## Lance tous les tests

test-back: ## Lance les tests PHPUnit
	$(CONSOLE) doctrine:database:create --env=test --if-not-exists -q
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
