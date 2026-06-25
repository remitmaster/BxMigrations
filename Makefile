.PHONY: install test phpstan cs cs-fix check

install:
	composer install

test:
	./vendor/bin/phpunit

phpstan:
	./vendor/bin/phpstan analyse --no-progress

cs:
	./vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes

cs-fix:
	./vendor/bin/php-cs-fixer fix --allow-risky=yes

check: cs phpstan test
