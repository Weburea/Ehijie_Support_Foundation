# Ehijie Ebhodaghe Love Support Foundation website

Vanilla PHP site with a Laravel-style structure. See `docs/PLAN.md`.

Built by Weburea Agency.

## Local setup

Needs PHP 8.3 or newer (8.4 preferred), Composer and Node.js. Node is only used to build
CSS and JavaScript on your computer; the live server never runs it.

```sh
composer install
npm install
cp .env.example .env
npm run build
php -S localhost:8000 -t public public/index.php
```

Then open http://localhost:8000. On a local copy, http://localhost:8000/core-check tests
routing, the form token, validation and rate limiting.

Run the tests with `vendor/bin/phpunit`. Use `npm run dev` to rebuild assets as you edit.

Only `public/` should ever be served. On the live server, point the domain's document root
at `public/`.
