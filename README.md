# UPSI Faculty Facility Booking Portal

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Set up on another computer

Clone or copy the project source to the new computer. Install PHP 8.2+ with
`intl`, `mbstring`, and `mysqli`, plus Composer and MariaDB or MySQL. From the
project directory, install the dependencies and create a new `.env`:

```bash
composer install --no-dev
cp .env.example .env
```

Create an empty `utf8mb4` database and a database user with permissions on that
database. Set the database name, host, port, user, and password in `.env`. Keep
`.env` private and set `app.baseURL` to the URL people will use, including the
trailing slash.

### Keep the current bookings and users

If you already have a backup, proceed to the import below. To take a fresh
backup, pause booking activity on the old computer so no changes are made
after the export. From a private folder outside the web root, export the app's
database:

```bash
mariadb-dump --host=127.0.0.1 --user=booking_app -p --single-transaction --no-tablespaces --skip-add-drop-table --result-file=facility-booking-backup.sql facility_booking
```

Use the database settings from the old computer's `.env`; add `--port` if it
uses a port other than 3306. The backup contains user records and password hashes:
transfer it privately and keep it out of Git.

On the new computer, import into the **empty** database before running any
migrations. Use the new computer's database settings:

```bash
mariadb --host=127.0.0.1 --user=booking_app -p facility_booking < facility-booking-backup.sql
php spark migrate
php spark migrate:status
```

Run the import from a directory containing the backup (in Command Prompt if on
Windows), and run the Spark commands from the project directory. On MySQL use
`mysqldump` and `mysql`; for an existing backup, use a compatible database server
and client. The backup includes migration history, so `migrate` applies only
updates that are missing. Skip the demo seed when restoring a database.

### Start a fresh demo instead

For an empty database, run:

```bash
php spark migrate
php spark db:seed BookingPortalSeeder
```

This installs nine facilities and 20 example bookings and adds the Haikal,
Aikman, and administrator demo accounts. Set `portal.demoAccounts = true` in
`.env` to use demo sign-in on a local or access-restricted host. Anyone who can
reach a demo-enabled site can use those accounts, including the administrator.
Keep demo access disabled for a public deployment. The demo seed does not create
real accounts, and the app has no self-registration.

### Run the portal

For a local check, use `php spark serve` and open `http://localhost:8080/`.
For hosting, configure your PHP web server to serve the `public/` directory,
route non-file requests to `public/index.php`, and give the PHP process write
access to `writable/`. Use the host's HTTPS URL for `app.baseURL` when HTTPS is
configured. Verify you can sign in and see the expected facilities and bookings
before switching traffic to the new computer.

The homepage and sign-in views are under `app/Views/public`, the workspace and
calendar under `app/Views/workspace`, and the booking, approval, and print views
under `app/Views/bookings`. Shared layout and browser assets are in
`app/Views/layouts` and `public/assets`, respectively.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
