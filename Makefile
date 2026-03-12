.PHONY: up down logs shell composer-install install

up:
	docker-compose up --build

down:
	docker-compose down

logs:
	docker-compose logs -f

shell:
	docker-compose exec web bash

composer-install:
	docker-compose exec web composer install -d /var/www/html || true

install:
	docker-compose exec web /usr/local/bin/setup_moodle.sh
