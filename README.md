# LibraryHub

[![PHP CI Application](https://github.com/wanan-dev/LibraryHub/actions/workflows/php-ci.yml/badge.svg?branch=main)](https://github.com/wanan-dev/LibraryHub/actions/workflows/php-ci.yml)

Вебсистема керування бібліотекою на базі PHP та Laravel.

## Запланований функціонал

- Реєстрація та авторизація користувачів.
- Управління каталогом книг.
- Управління авторами та категоріями.
- Видача та повернення книг.
- REST API.
- Автоматизоване тестування та CI/CD.

## Technologies

- PHP
- Laravel
- SQLite
- Blade
- GitHub Actions

## Запуск тестів

```bash
composer install
php vendor/bin/phpunit tests/Unit
php vendor/bin/pint --test

```
## CI/CD
GitHub Actions: PHP 8.3, Composer, Pint, PHPUnit.
