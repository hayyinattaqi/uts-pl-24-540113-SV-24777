# Tahap 1: build aplikasi Vue dengan Node. Tag versi lengkap + digest, varian Alpine.
FROM node:22.24.0-alpine3.25@sha256:83d923b3c7447fd998cbada9d918d67f64efc7375a104f4ce681f0e8cd496400 AS build

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

RUN npm run build

# Tahap 2: hanya hasil build disajikan Nginx. Tidak ada Node maupun node_modules.
# nginx-unprivileged (dari NGINX Inc.) sudah disiapkan untuk berjalan sebagai user
# nginx (UID 101): listen di port 8080, pid dan cache di /tmp. Varian -slim: modul minimal.
# Cabang mainline 1.31.7 dipilih karena 1.30.6 (stable) masih terkena CVE-2026-113425 (CRITICAL).
FROM nginxinc/nginx-unprivileged:1.31.7-alpine3.24-slim@sha256:a8cb0f33d51fa107c96fd2bd3a71aaf564ec131e9d2bdf8700944f0ed8b170d7

LABEL org.opencontainers.image.source="https://github.com/hayyinattaqi/uts-pl-24-540113-SV-24777"

# Pasang tambalan keamanan paket Alpine yang sudah rilis tapi belum ada di base image.
# Butuh root sesaat; setelah itu kembali ke user nginx.
USER root
RUN apk upgrade --no-cache

# Berkas statis dan konfigurasi sengaja dimiliki root (read-only bagi user nginx):
# Nginx cukup membaca, jadi tidak perlu --chown ke user nginx di sini.
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/ || exit 1
