# syntax=docker/dockerfile:1
FROM composer:2@sha256:ca11f643d7791ebdd90a34fc20caf11380d434007ae539a9ea75cd9212e13dca AS composer
FROM php:8.3-cli-bookworm@sha256:232331112d3a7c5b98edeeddc3b85f610172f99352c0635fe6b3e166e47062cb
# Optional trusted corporate CA bundle for restricted development environments.
RUN --mount=type=secret,id=cloud_ca,mode=0444 \
    if [ -f /run/secrets/cloud_ca ]; then printf 'Acquire::https::CaInfo "/run/secrets/cloud_ca";\n' > /etc/apt/apt.conf.d/99cloud-ca; fi; \
    sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources && \
    apt-get update && apt-get install -y --no-install-recommends ffmpeg git unzip libpq-dev libonig-dev libxml2-dev libzip-dev && \
    docker-php-ext-install -j2 pdo_pgsql mbstring dom xml xmlwriter zip && \
    rm -rf /var/lib/apt/lists/* && rm -f /etc/apt/apt.conf.d/99cloud-ca
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY media-upload.ini /usr/local/etc/php/conf.d/media-upload.ini
WORKDIR /app
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
