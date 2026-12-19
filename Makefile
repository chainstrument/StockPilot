.DEFAULT_GOAL := help
.PHONY: help install build up down restart logs ps sh psql reset test lint

-include .env

COMPOSE := docker compose

help: ## Affiche cette aide
	@grep -E '^[a-z-]+:.*?## ' Makefile | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

.env:
	@sed -e "s/^HOST_UID=.*/HOST_UID=$$(id -u)/" \
	     -e "s/^HOST_GID=.*/HOST_GID=$$(id -g)/" \
	     -e "s/^POSTGRES_PASSWORD=.*/POSTGRES_PASSWORD=$$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')/" \
	     .env.dist > .env
	@echo ".env créé, avec un mot de passe PostgreSQL aléatoire."

install: .env build up ## Installe tout : .env, images, démarrage
	@# T-02 : dépendances Composer, migrations, fixtures

build: .env ## Construit les images Docker
	$(COMPOSE) build --pull

up: .env ## Démarre l'environnement
	$(COMPOSE) up -d --wait
	@echo ""
	@echo "  Front        http://localhost:$(FRONT_PORT)"
	@echo "  API          http://localhost:$(API_PORT)"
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

test: ## Lance tous les tests
	@echo "Aucun test pour l'instant : ils arrivent avec T-02 (back) et T-03 (front)."

lint: ## Lance l'analyse statique
	@echo "Aucune analyse pour l'instant : elle arrive avec T-02 (back) et T-03 (front)."
