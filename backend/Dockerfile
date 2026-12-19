# Base image dikunci dengan tag versi lengkap DAN digest, varian Alpine (kecil).
# Digest memastikan isi image tidak berubah walau tag-nya di-push ulang di registry.
FROM dunglas/frankenphp:1.14.2-php8.3-alpine@sha256:d30cba75fe7e66b0e8b69c7b3b73b72d97d109f89a3bd4ba9ddcedac9a54e487 AS base

# apk upgrade: tambalan keamanan paket Alpine yang sudah rilis tapi belum ada di base image.
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql zip

# ---------------------------------------------------------------------------
# Tahap vendor: Composer hanya ada di tahap ini, tidak ikut ke image akhir.
# ---------------------------------------------------------------------------
FROM base AS vendor

COPY --from=composer:2.8.12@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c /usr/bin/composer /usr/bin/composer

WORKDIR /app

# composer.json + composer.lock disalin dan dipasang sebelum kode aplikasi,
# supaya layer dependensi tetap ter-cache selama lockfile tidak berubah.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    # Pisahkan folder yang harus bisa ditulis, supaya di tahap akhir folder itu
    # dibuat oleh COPY --chown (folder induknya ikut dimiliki user app).
    && mkdir -p /writable/bootstrap \
    && mv storage /writable/storage \
    && mv bootstrap/cache /writable/bootstrap/cache

# ---------------------------------------------------------------------------
# Tahap akhir: runtime saja, berjalan sebagai user non-root.
# ---------------------------------------------------------------------------
FROM base

LABEL org.opencontainers.image.source="https://github.com/hayyinattaqi/uts-pl-24-540113-SV-24777"

ARG APP_UID=10001
ARG APP_GID=10001

# User sistem tanpa shell login dan tanpa home.
# setcap -r: port 8000 tidak butuh CAP_NET_BIND_SERVICE, dan tanpa file capability
# binary tetap bisa dijalankan walau compose memakai cap_drop: [ALL].
# Caddy perlu menulis ke /data/caddy dan /config/caddy.
RUN addgroup -S -g "${APP_GID}" app \
    && adduser -S -D -H -u "${APP_UID}" -G app -s /sbin/nologin app \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R app:app /data/caddy /config/caddy

WORKDIR /app

# Kode aplikasi dimiliki root: user app hanya bisa membaca, tidak bisa mengubah kode.
COPY --from=vendor /app /app
# Hanya storage/ dan bootstrap/cache (beserta isinya) yang dimiliki user app.
COPY --from=vendor --chown=app:app /writable/storage /app/storage
COPY --from=vendor --chown=app:app /writable/bootstrap/cache /app/bootstrap/cache

COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh

USER app

EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=5s --start-period=20s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8000/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
