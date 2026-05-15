SAIL := ./sail
ARTISAN := $(SAIL) artisan
COMPOSER := $(SAIL) composer
BUN := $(SAIL) bun
HOST_UID := $(shell id -u)
HOST_GID := $(shell id -g)

.DEFAULT_GOAL := help

.PHONY: help env env-user bootstrap setup deploy up down stop restart ps build build-no-cache rebuild \
	composer-install bun-install key key-if-empty migrate migrate-force migrate-fresh optimize cache-clear \
	horizon queue-once shell root-shell psql redis test pint pint-check stan lint style check doc \
	hooks-install

help:
	@printf "%s\n" "Notification Service Make targets"
	@printf "%s\n" ""
	@printf "%s\n" "Deploy:"
	@printf "%s\n" "  make bootstrap      First local deploy after git clone"
	@printf "%s\n" "  make deploy         Regular deploy/update: env, up, composer install, migrate --force, optimize"
	@printf "%s\n" "  make setup          Alias for bootstrap"
	@printf "%s\n" ""
	@printf "%s\n" "Sail:"
	@printf "%s\n" "  make up             Start containers in background"
	@printf "%s\n" "  make down           Stop and remove containers/networks"
	@printf "%s\n" "  make restart        Restart containers"
	@printf "%s\n" "  make ps             Show containers"
	@printf "%s\n" ""
	@printf "%s\n" "App:"
	@printf "%s\n" "  make env            Create .env and write current WWWUSER/WWWGROUP"
	@printf "%s\n" "  make migrate        Run migrations"
	@printf "%s\n" "  make horizon        Run Horizon"
	@printf "%s\n" "  make test           Run Pest/PHPUnit compact suite"
	@printf "%s\n" "  make check          Run pint, phpstan and tests"

env:
	@cp -n .env.example .env
	@$(MAKE) env-user

env-user:
	@if grep -q '^WWWUSER=' .env; then \
		sed -i 's/^WWWUSER=.*/WWWUSER=$(HOST_UID)/' .env; \
	else \
		printf "%s\n" "WWWUSER=$(HOST_UID)" >> .env; \
	fi
	@if grep -q '^WWWGROUP=' .env; then \
		sed -i 's/^WWWGROUP=.*/WWWGROUP=$(HOST_GID)/' .env; \
	else \
		printf "%s\n" "WWWGROUP=$(HOST_GID)" >> .env; \
	fi

bootstrap: env
	@test -x $(SAIL) || chmod +x $(SAIL)
	$(SAIL) up -d --build
	$(COMPOSER) install
	$(MAKE) key-if-empty
	$(ARTISAN) migrate --no-interaction

setup: bootstrap

deploy: env
	$(SAIL) up -d
	$(COMPOSER) install
	$(ARTISAN) migrate --force --no-interaction
	$(ARTISAN) optimize

up: env
	$(SAIL) up -d

down:
	$(SAIL) down

stop:
	$(SAIL) stop

restart:
	$(SAIL) restart

ps:
	$(SAIL) ps

build:
	$(SAIL) build

build-no-cache:
	$(SAIL) build --no-cache

rebuild: build
	$(SAIL) up -d

composer-install:
	$(COMPOSER) install

bun-install:
	$(BUN) install

key:
	$(ARTISAN) key:generate --no-interaction

key-if-empty:
	@if grep -q '^APP_KEY=$$' .env; then \
		$(ARTISAN) key:generate --no-interaction; \
	else \
		printf "%s\n" "APP_KEY already set"; \
	fi

migrate:
	$(ARTISAN) migrate --no-interaction

migrate-force:
	$(ARTISAN) migrate --force --no-interaction

migrate-fresh:
	$(ARTISAN) migrate:fresh --no-interaction

optimize:
	$(ARTISAN) optimize

cache-clear:
	$(ARTISAN) optimize:clear

horizon:
	$(ARTISAN) horizon

queue-once:
	$(ARTISAN) queue:work --once

shell:
	$(SAIL) shell

root-shell:
	$(SAIL) root-shell

psql:
	$(SAIL) psql

redis:
	$(SAIL) redis

test:
	$(ARTISAN) test --compact

pint:
	$(SAIL) pint --dirty --format agent

pint-check:
	$(SAIL) pint --test --format agent

stan:
	$(COMPOSER) exec phpstan analyse -- --memory-limit=1G

lint: pint-check stan

style: pint

check: pint stan test

doc:
	$(ARTISAN) l5-swagger:generate

hooks-install:
	git config core.hooksPath .githooks
	chmod +x .githooks/pre-commit
