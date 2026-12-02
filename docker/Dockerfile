# The RailMumbai app on PHP 8.6 with Apache. Built by docker-compose.yml.
FROM php:8.6-apache

RUN apt-get update \
	&& apt-get install -y --no-install-recommends libpng-dev \
	&& docker-php-ext-install mysqli gd \
	&& rm -rf /var/lib/apt/lists/*

# Production settings: PHP errors go to the container log, not the page, and
# neither PHP nor Apache announces its version. The app's .htaccess gives pages
# clean addresses (/user for user.php) and hides everything that isn't public.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
	&& echo 'expose_php = Off' > "$PHP_INI_DIR/conf.d/railmumbai.ini" \
	&& a2enmod rewrite \
	&& printf '%s\n' 'ServerTokens Prod' 'ServerSignature Off' \
		'<Directory /var/www/html>' '	AllowOverride All' '</Directory>' \
		> /etc/apache2/conf-enabled/zz-railmumbai.conf

# Settings come from the environment (docker-compose.yml passes in .env).
COPY . /var/www/html/
