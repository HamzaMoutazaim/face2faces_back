#!/bin/bash
cd /var/www/api/
composer install
make fixBug
make flush
make right