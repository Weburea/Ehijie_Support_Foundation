# Ehijie Ebhodaghe Love Support Foundation website

Vanilla PHP site with a Laravel-style structure. See `docs/PLAN.md`.

Built by Weburea Agency.

## Local setup with XAMPP

Needs PHP 8.2 or newer, Composer and Node.js. Node is only used to build
CSS and JavaScript on your computer; the live server never runs it.

```sh
composer install
npm install
cp .env.example .env
php cli.php key:generate
php cli.php db:create
php cli.php migrate:fresh --seed
php cli.php media:import
npm run build
```

Emails are written to `storage/logs/mail-*.log` while `MAIL_DRIVER=log`. On the live
site set `MAIL_DRIVER=smtp` with the SMTP details, and add a cron job that runs
`php cli.php mail:send` every five minutes to retry any email that failed.

Start Apache and MySQL in XAMPP, then open
http://localhost/ehijie-support-foundation-starter. The root `.htaccess` passes every
request into `public/`, so `.env` and the source code cannot be fetched.

On a local copy, `/core-check` tests routing, the form token, validation and rate limiting.

## Admin

The admin is at `/manage`. Create the first Owner account with:

```sh
php cli.php user:create --email=you@example.org --name="Your Name"
```

It prints a temporary password. Sign in, set up two-step sign-in with an
authenticator app (Google or Microsoft Authenticator), then change the password
under My account. Owners add other staff under Users.

Run the tests with `vendor/bin/phpunit`. Use `npm run dev` to rebuild assets as you edit.

On the live server, point the domain's document root at `public/` and set `APP_URL`.
