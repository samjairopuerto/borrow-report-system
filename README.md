# IT Equipment Borrowing System

A web application for lending and tracking IT equipment (laptops, test devices, cameras, peripherals, cables and consumables). Borrowers request items, custodians approve and hand them over, and every return is inspected and recorded in an audit log.

Built with **Laravel 13**, **PHP 8.3+**, **SQLite**, **Blade** and **Tailwind CSS 4**.

## Features

- Catalog with search by name, asset tag, serial number or category, and filters for location and availability by date
- Borrow requests with pickup and return dates, a purpose, and optional approval
- Check-out with ID verification and a condition checklist
- Return and inspection that flags damage, missing accessories and late returns
- Protection against double-booking, using database transactions and row locking
- Dashboard showing active loans, items due today, overdue items and pending approvals
- Roles: **Borrower**, **Custodian** and **Admin**
- Settings for maximum loan days, maximum active items, grace period and auto-approval
- Append-only audit log and CSV reports

## Requirements

Install these first:

- [Git](https://git-scm.com/downloads)
- [PHP 8.3 or newer](https://www.php.net/downloads) with the `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl` and `fileinfo` extensions enabled
- [Composer](https://getcomposer.org/download/)
- [Node.js](https://nodejs.org/) 20 or newer, with npm

## Run it from GitHub

### 1. Clone the repository

```sh
git clone https://github.com/samjairopuerto/borrow-report-system.git
cd borrow-report-system
```

If the project is on a branch other than `main`, switch to it, for example `git checkout borrowing-system`.

### 2. Install dependencies

```sh
composer install
npm install
```

### 3. Create the environment file and key

Windows (PowerShell):

```powershell
copy .env.example .env
php artisan key:generate
```

macOS / Linux:

```sh
cp .env.example .env
php artisan key:generate
```

### 4. Create the database

Create an empty database file:

Windows (PowerShell):

```powershell
New-Item database\database.sqlite -ItemType File
```

macOS / Linux:

```sh
touch database/database.sqlite
```

Then create the tables and load the sample data:

```sh
php artisan migrate:fresh --seed
```

> `migrate:fresh` erases everything in the local database. Use it only for first-time setup or to reset the demo data.

### 5. Build the styles

```sh
npm run build
```

### 6. Start the system

```sh
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser. Press `Ctrl+C` in the terminal to stop the server.

Next time, you only need `php artisan serve`.

## Demo accounts

The password for every account is `password`.

| Email | Role | What to try |
|---|---|---|
| `admin@example.com` | Admin | Users, settings and the audit log |
| `custodian@example.com` | Custodian | Approvals, check-outs and returns |
| `maria@example.com` | Borrower | Browse the catalog and request items |
| `juan@example.com` | Borrower | Has an overdue loan, so new requests are blocked |
| `liza@example.com` | Borrower | Has a test phone on loan |
| `paolo@example.com` | Trusted borrower | Requests are approved automatically |

## Try the full borrowing process

1. Sign in as `maria@example.com`, open **Catalog**, and add an item such as *Dev laptop B*.
2. Open **Selection**, enter a purpose and submit the request.
3. Sign out and sign in as `custodian@example.com`.
4. Open the request from the dashboard and click **Approve**.
5. Click **Check out**, tick the checklist, write the condition, confirm the ID check and confirm the handover.
6. Click **Record return**, tick what came back, write the condition and save.

Open the audit log as `admin@example.com` to see every step recorded.

## Run the tests

```sh
php artisan test
```

## Scheduled task

`php artisan loans:refresh` flags overdue loans and cancels reservations that were never collected. It is scheduled hourly. For local testing run `php artisan schedule:work`. The screens work out "overdue" from dates, so they stay correct even if the task is not running.

## Project structure

| Folder | Contents |
|---|---|
| `app/Services` | Business rules: requests, check-out, returns, locking, audit |
| `app/Http` | Controllers, form validation and role middleware |
| `app/Models` | Eloquent models |
| `resources/views` | Blade screens |
| `database/migrations` | Database schema |
| `database/seeders` | Demo data |
| `tests` | Automated tests |
| `docs` | Extra documentation |

## Troubleshooting

| Problem | Fix |
|---|---|
| `could not find driver` | In `php.ini`, remove the `;` before `extension=pdo_sqlite` and `extension=sqlite3`, then restart the terminal. |
| `No application encryption key has been generated` | Run `php artisan key:generate`. |
| `Vite manifest not found` or unstyled pages | Run `npm install` and then `npm run build`. |
| Still see the Laravel welcome page | Make sure you are in the project folder and run `php artisan optimize:clear`. |
| Cannot sign in | Reset the demo data with `php artisan migrate:fresh --seed`. |

## Security notes

The demo accounts use a known password and are for local testing only. For real use, set `APP_ENV=production` and `APP_DEBUG=false`, create your own administrator with `php artisan app:create-admin` instead of seeding, and serve the site over HTTPS.

## License

Released under the [MIT license](https://opensource.org/licenses/MIT).
