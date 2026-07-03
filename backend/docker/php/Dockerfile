FROM php:8.3-cli

# Dependências de sistema para as extensões (soap/libxml, gd p/ DANFE, zip, mysql)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libxml2-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libcurl4-openssl-dev \
        libssl-dev \
        libonig-dev \
        unzip \
        git \
    && rm -rf /var/lib/apt/lists/*

# Extensões PHP exigidas pelo sped-nfe / Laravel
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        soap \
        gd \
        zip \
        pdo_mysql \
        mbstring \
        bcmath \
        curl \
        dom \
        xml \
        fileinfo

# openssl e json já vêm habilitados no PHP 8.3

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Usuário não-root alinhado ao host (evita problemas de permissão em volume)
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app 2>/dev/null || true \
    && useradd -u ${UID} -g ${GID} -m app 2>/dev/null || true

EXPOSE 8000

# artisan serve escutando em todas as interfaces do container
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
