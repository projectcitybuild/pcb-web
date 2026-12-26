FROM php:8.6-cli-alpine3.25

RUN addgroup -g 1000 -S user && adduser -u 1000 -D user -G user
RUN apk add --no-cache bash curl git nano openssh-client-default

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install zip extension
RUN apk add --no-cache libzip-dev unzip && \
    docker-php-ext-install zip

# Install bcmath extension
RUN docker-php-ext-install bcmath

# Install GD with JPEG support for Instagram image watermarking
RUN apk add --no-cache freetype-dev libjpeg-turbo-dev libpng-dev && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install gd

# Install intl extension
RUN apk add --no-cache icu-dev && \
    docker-php-ext-install intl

# Install MariaDB PDO driver
RUN apk add --no-cache mariadb-connector-c-dev mariadb-client && \
    docker-php-ext-install pdo pdo_mysql

# Install xdebug and sqlite for CI pipelines
# PHP 8.6's DOM HTML5 parser uses Lexbor headers from the PHP source tree.
RUN --mount=type=bind,from=ghcr.io/php/pie:1.6.0-bin,source=/pie,target=/usr/local/bin/pie \
    apk add --no-cache --virtual .ci-build-deps $PHPIZE_DEPS libtool curl-dev libxml2-dev oniguruma-dev sqlite-dev linux-headers && \
    CPPFLAGS="$PHP_CPPFLAGS -I/usr/src/php -I/usr/src/php/ext/lexbor" docker-php-ext-install curl dom mbstring pcntl pdo_sqlite && \
    pie install --no-cache 'xdebug/xdebug:^3.6@alpha' && \
    apk add --no-cache libxml2 oniguruma sqlite-libs && \
    apk del .ci-build-deps

# Install Redis driver
RUN mkdir -p /usr/src/php/ext/redis; \
    curl -fsSL --ipv4 https://github.com/phpredis/phpredis/archive/6.4.0RC1.tar.gz | tar xvz -C "/usr/src/php/ext/redis" --strip 1; \
    docker-php-ext-install redis

# Install PCOV, which collects code coverage in much less time than Xdebug. PHPUnit prefers it when it is enabled, so
# it stays disabled unless PCOV_ENABLED=1 is set. The latest release (1.0.12) does not compile with PHP 8.6.
RUN mkdir -p /usr/src/php/ext/pcov && \
    curl -fsSL --ipv4 https://github.com/krakjoe/pcov/archive/3795c08561d69ca7f55f693492de59a65a6a182d.tar.gz | tar xvz -C "/usr/src/php/ext/pcov" --strip 1 && \
    docker-php-ext-install pcov && \
    echo 'pcov.enabled=${PCOV_ENABLED:-0}' >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini

RUN apk add --no-cache nodejs npm

# Prevent container from exiting early
USER user
CMD ["sleep", "infinity"]
