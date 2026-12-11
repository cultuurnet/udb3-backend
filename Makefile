.PHONY: up up-xdebug logs down bash config install migrate init ci stan cs cs-fix test feature feature-parallel destroy \
	acc-test-build acc-test-up acc-test-migrate acc-test-init acc-test-feature-ci acc-test-logs acc-test-down

# The base file on its own, without docker-compose.override.yml
ACC_TEST_COMPOSE = docker compose -f docker-compose.yml

# The image the acceptance-test stack runs. The default is a local tag produced by
# `acc-test-build` from this checkout, so the branch's own application code is what gets tested.
ENTRY_API_IMAGE ?= uitdatabank/entry-api:acc-test
export ENTRY_API_IMAGE

# Behat runs as the owner of the checkout, so the files it writes (vendor/, output/) aren't root-owned
ACC_TEST_USER ?= $(shell id -u):$(shell id -g)
export ACC_TEST_USER

# A fresh container for every step, so nothing (e.g. cached tokens in /tmp) carries over
ACC_TEST_RUN = $(ACC_TEST_COMPOSE) --profile acc-test run --rm -T acceptance-tests

up:
	docker compose up -d

build:
	docker compose up --detach --build

down:
	docker compose down

bash:
	docker compose exec entry-api bash

up-xdebug:
	XDEBUG_MODE=debug docker compose up -d

logs:
	docker compose logs --follow

config:
	sh ./docker/config.sh

install:
	docker compose exec entry-api composer install

migrate:
	docker compose exec entry-api ./vendor/bin/doctrine-dbal migrations:migrate --no-interaction

init: install migrate

ci:
	docker compose exec entry-api composer ci

stan:
	docker compose exec entry-api composer phpstan

cs:
	docker compose exec entry-api composer cs

cs-fix:
	docker compose exec entry-api composer cs-fix

test:
	docker compose exec entry-api composer test

test-filter:
	docker compose exec entry-api composer test -- --filter=$(filter)

test-group:
	docker compose exec entry-api composer test -- --group=$(group)

feature-init:
	docker compose exec entry-api composer feature -- --suite=init

feature-tag:
	docker compose exec entry-api composer feature -- --tags $(tag)

feature-ci:
	docker compose exec -e JUNIT_DIRECTORY=output/junit entry-api bin/feature-parallel.sh

feature:
	docker compose exec entry-api composer feature -- --suite=default

feature-parallel:
	docker compose exec entry-api bin/feature-parallel.sh

feature-sapi3:
	docker compose exec entry-api composer feature -- --suite=sapi3

feature-filter:
	docker compose exec entry-api composer feature -- $(path)

feature-random:
	docker compose exec entry-api composer feature -- --order=random --suite=default

rector:
	docker compose exec entry-api composer rector

rector-fix:
	docker compose exec entry-api composer rector-fix

destroy:
	docker compose down --rmi all --volumes

# Builds two images: the production target (no dev tooling, vendor/ baked in) that the app
# containers run, and the dev target that the acceptance-tests container runs Behat in
acc-test-build:
	docker build -t $(ENTRY_API_IMAGE) .
	$(ACC_TEST_COMPOSE) --profile acc-test build acceptance-tests

acc-test-up:
	$(ACC_TEST_COMPOSE) up -d --wait --wait-timeout 300

acc-test-migrate:
	$(ACC_TEST_COMPOSE) exec -T entry-api ./vendor/bin/doctrine-dbal migrations:migrate --no-interaction

# Behat and its dependencies are dev packages, installed in the checkout for the test runner only
acc-test-init:
	$(ACC_TEST_RUN) composer install --no-interaction
	$(ACC_TEST_RUN) composer feature -- --suite=init

acc-test-feature-ci:
	$(ACC_TEST_RUN) env JUNIT_DIRECTORY=output/junit bin/feature-parallel.sh

acc-test-logs:
	$(ACC_TEST_COMPOSE) logs --no-color --timestamps

acc-test-down:
	$(ACC_TEST_COMPOSE) --profile acc-test down -v --remove-orphans
