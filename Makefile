# Local development commands. Requires Docker with Compose v2.
# On Windows run make from Git Bash or WSL.

COMPOSE ?= docker compose
RUN      = $(COMPOSE) run --rm --no-deps app
EXEC     = $(COMPOSE) exec app
# Commands that write application data or files under storage/ (payload key,
# logs, uploads) run as the PHP-FPM user, so the web server can read them.
EXEC_APP = $(COMPOSE) exec --user www-data app
MYSQL_IMAGE ?= mysql:8.0
PHPSTAN  = php -d memory_limit=1G tools/phpstan/vendor/bin/phpstan
PHP_LINT_DIRS = app config lang public scripts templates tests demo-seed.php demo-seed-mysql.php

.DEFAULT_GOAL := help
.PHONY: help up down build restart logs shell migrate seed seed-demo test lint php-lint phpstan phpstan-tools phpstan-baseline

help: ## List the available commands
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  make %-18s %s\n", $$1, $$2}'

.env:
	cp .env.example .env

up: .env ## Build and start PHP-FPM, Nginx, MySQL and Mailpit (http://localhost:8080)
	$(COMPOSE) up -d --build --wait

down: ## Stop the containers, including the test daemon (database volumes are kept)
	$(COMPOSE) --profile tools down

build: ## Rebuild the PHP image
	$(COMPOSE) build app

restart: down up ## Restart the environment

logs: ## Follow container logs
	$(COMPOSE) logs -f

shell: ## Open a shell in the PHP container
	$(EXEC) bash

migrate: ## Apply pending database migrations
	$(EXEC_APP) php scripts/migrate.php

seed: ## Migrate, then (re)create test businesses A and B with users, services, customers and bookings
	$(EXEC_APP) php scripts/seed-dev.php

seed-demo: ## (Re)create the "Szalon Minta" hairdresser demo business (after make seed)
	$(EXEC_APP) php scripts/seed-demo-hairdresser.php

test: ## Run PHPUnit against a disposable MySQL (never the dev database). Extra args: make test ARGS="--filter X"
	$(COMPOSE) --profile tools run --rm tools php scripts/test-isolated.php --mysql-image=$(MYSQL_IMAGE) $(ARGS)

lint: php-lint phpstan ## PHP syntax check and PHPStan

php-lint: ## Syntax-check every PHP file
	$(RUN) sh -c 'find $(PHP_LINT_DIRS) -name "*.php" -print0 | xargs -0 -n1 -P8 php -l > /tmp/php-lint.log 2>&1 || { grep -v "^No syntax errors" /tmp/php-lint.log; exit 1; }; echo "PHP lint: no syntax errors"'

phpstan-tools:
	$(RUN) sh -c 'test -x tools/phpstan/vendor/bin/phpstan || composer install --no-interaction --no-progress -d tools/phpstan'

phpstan: phpstan-tools ## Static analysis (new errors fail; known upstream ones are in the baseline)
	$(RUN) $(PHPSTAN) analyse --no-progress

phpstan-baseline: phpstan-tools ## Regenerate phpstan-baseline.neon (only after fixing baseline entries)
	$(RUN) $(PHPSTAN) analyse --no-progress --generate-baseline phpstan-baseline.neon
