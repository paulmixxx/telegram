RUN = docker compose run --rm php

.PHONY: install check fix test phpstan cs-check cs-fix rector rector-check

install:
	$(RUN) composer install --no-interaction

check: composer-validate cs-check phpstan rector-check test
fix: composer-validate cs-fix phpstan rector test

composer-validate:
	$(RUN) composer validate --strict --no-interaction

test:
	$(RUN) vendor/bin/phpunit

phpstan:
	$(RUN) vendor/bin/phpstan analyse --memory-limit=512M

cs-check:
	$(RUN) vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix:
	$(RUN) vendor/bin/php-cs-fixer fix

rector:
	$(RUN) vendor/bin/rector process

rector-check:
	$(RUN) vendor/bin/rector process --dry-run
