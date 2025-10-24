############################################
## 		   Makefile for FaceWork 	  	  ##
############################################

flushBug:
	rm -rf /var/www/api.neoface.app/var/cache/de_
	rm -rf /var/www/api.neoface.app/var/cache/dev
	rm -rf /var/www/api.neoface.app/var/cache/prod

flush:
	php bin/console cache:clear --env=dev
	php bin/console cache:clear --env=prod
	php bin/console doctrine:schema:update --force
	php bin/console doctrine:cache:clear-metadata
	php bin/console doctrine:cache:clear-query
	php bin/console doctrine:cache:clear-result

fixBug:
	rm vendor/api-platform/core/src/HttpCache/VarnishPurger.php
	cp VarnishPurger.txt vendor/api-platform/core/src/HttpCache/VarnishPurger.txt
	mv vendor/api-platform/core/src/HttpCache/VarnishPurger.txt vendor/api-platform/core/src/HttpCache/VarnishPurger.php

right:
	sudo chown -R root:www-data var/cache
	sudo chown -R root:www-data var/log
	sudo chmod -R 777 var/cache
	sudo chmod -R 777 var/log
	sudo chmod -R 777 public/media

prod:
	git pull --no-edit origin master
	composer install
	make fixBug
	make flush
	make right

staging:
	git pull --no-edit origin staging
	composer install
	make fixBug
	make flush
	make right
