ARG PHP_VERSION=8.1
FROM php:${PHP_VERSION}-cli-bookworm

# System dependencies + PDO drivers (MySQL is the real target; SQLite kept for local runs)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libsqlite3-dev \
    default-mysql-client \
    && docker-php-ext-install pdo_mysql pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer/composer:latest-bin /composer /usr/bin/composer

# Avoid git "dubious ownership" warning when /app is mounted as a volume
RUN git config --global --add safe.directory /app

WORKDIR /app
