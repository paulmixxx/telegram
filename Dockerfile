FROM composer:2.9 AS composer

FROM php:8.4-cli-alpine

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app
