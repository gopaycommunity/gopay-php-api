# Development commands, everything runs in Docker (compose.yaml), the host needs
# only Docker with Compose and make. `make` or `make help` lists the targets.
#
# PHP version for single-version targets: make test-unit PHP=8.5 (default 8.1)

PHP ?= 8.1
PHP_VERSIONS := 8.1 8.2 8.3 8.4 8.5

# compose.yaml service of a PHP version: 8.1 -> php81
service = php$(subst .,,$(1))

# containers run as the host user, so files in the project are not root-owned
export UID := $(shell id -u)
export GID := $(shell id -g)

COMPOSE := docker compose
RUN := $(COMPOSE) run --rm
RUN_PHP := $(RUN) $(call service,$(PHP))

.DEFAULT_GOAL := help
.PHONY: help setup build rebuild install update shell composer test test-unit test-integration \
	coverage phpstan cs-check cs-fix validate audit test-all check check-integration \
	guzzle8 hooks clean $(addprefix test-unit-,$(PHP_VERSIONS))

help: ## List targets
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z0-9_.-]+:.*## / {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)
	@echo
	@echo "  PHP=<version> selects the PHP version ($(PHP_VERSIONS)), default 8.1"

## Setup

# sequential on purpose (also with make -j): hooks need bin/captainhook from install
setup: ## First run: build images, composer install, pre-commit hook running in Docker
	$(MAKE) build
	$(MAKE) install
	$(MAKE) hooks

## Docker images

build: ## Build images for all PHP versions
	$(COMPOSE) build

rebuild: ## Rebuild images from fresh base images, without cache
	$(COMPOSE) build --pull --no-cache

## Dependencies

install: ## composer install
	$(RUN_PHP) composer install --prefer-dist --no-progress

update: ## composer update (lock pinned to PHP 8.1 by config.platform.php)
	$(RUN_PHP) composer update --prefer-dist --no-progress

composer: ## Any composer command: make composer ARGS="show guzzlehttp/*"
	$(RUN_PHP) composer $(ARGS)

shell: ## Bash in the container: make shell PHP=8.4
	$(RUN_PHP) bash

## Tests

test: ## All tests (integration tests call the GoPay sandbox)
	$(RUN_PHP) composer test

test-unit: ## Offline unit tests
	$(RUN_PHP) php bin/phpunit --testsuite unit

test-integration: ## Integration tests against the GoPay sandbox, GOPAY_TEST_DEBUG=1 prints responses
	$(RUN_PHP) composer test:integration

coverage: ## All tests + HTML report in build/coverage/html (pcov)
	$(RUN) -e PCOV_ENABLED=1 $(call service,$(PHP)) composer test:coverage

test-all: $(addprefix test-unit-,$(PHP_VERSIONS)) ## Unit tests on every supported PHP version

# PHPUnit directly as in CI, Composer's own phar prints deprecations on PHP 8.4+
$(addprefix test-unit-,$(PHP_VERSIONS)): test-unit-%:
	@echo "==> unit tests on PHP $*"
	$(RUN) $(call service,$*) php bin/phpunit --testsuite unit

## Code quality

phpstan: ## PHPStan (level 8)
	$(RUN_PHP) composer phpstan

cs-check: ## PHP-CS-Fixer dry run with diff
	$(RUN_PHP) composer cs-check

cs-fix: ## Apply coding style fixes
	$(RUN_PHP) composer cs-fix

validate: ## composer validate --strict
	$(RUN_PHP) composer validate --strict

audit: ## Security audit of locked dependencies
	$(RUN_PHP) composer security-audit

## CI

check: validate install audit cs-check phpstan test-all ## What CI runs, without integration tests
	@echo "All checks passed."

check-integration: check ## check + integration tests with coverage on PHP 8.4 (CI integration job)
	$(MAKE) coverage PHP=8.4

guzzle8: ## PHPStan + unit tests with Guzzle 8 (CI guzzle-8 job), then restores composer.lock
	@git diff --quiet -- composer.lock || { echo "composer.lock has local changes, commit or stash them first"; exit 1; }
	$(RUN_PHP) composer update guzzlehttp/guzzle:^8.0 --with-all-dependencies --prefer-dist --no-progress; \
	status=$$?; \
	if [ $$status -eq 0 ]; then \
		$(RUN_PHP) composer show 'guzzlehttp/*' && \
		$(RUN_PHP) composer phpstan && \
		$(RUN_PHP) php bin/phpunit --testsuite unit; \
		status=$$?; \
	fi; \
	git checkout -- composer.lock && $(RUN_PHP) composer install --prefer-dist --no-progress; \
	exit $$status

## Other

# Only hooks enabled in captainhook.json, disabled ones (installed by composer install)
# are removed so that git does not start a container for each of them.
hooks: ## Install the git pre-commit hook running in Docker (no PHP needed on the host)
	$(RUN) php81 sh -c 'bin/captainhook uninstall -f --only-disabled \
		&& bin/captainhook install -f --only-enabled --run-mode=docker \
			--run-exec="docker compose run --rm -T php81" --run-path=bin/captainhook'

clean: ## Remove containers, the Composer cache volume and the images
	$(COMPOSE) down --volumes --rmi local
