# IT Equipment Borrowing System

Laravel 13, PHP 8.3+, SQLite (MariaDB/MySQL and PostgreSQL also work), Blade + Tailwind 4, session authentication.

## Setup

Run these in the project folder.

```sh
composer install                 # no new PHP packages were added
php artisan migrate:fresh --seed # WARNING: erases the current database, then loads demo data
php artisan serve                # http://localhost:8000
```

Compiled CSS/JS is included in `public/build`. After editing views or CSS: `npm install && npm run build`.

To keep existing data, use `php artisan migrate` (adds the new tables and columns) and then
`php artisan app:create-admin`.

The time zone defaults to `Asia/Manila`; override with `APP_TIMEZONE` in `.env`.

### Demo accounts (password: `password`)

| Email | Role | Scenario |
|---|---|---|
| admin@example.com | Admin | everything |
| custodian@example.com | Custodian | approvals, handover, returns |
| maria@example.com | Borrower | a camera due today, a request awaiting approval |
| juan@example.com | Borrower | **overdue** laptop and cable (cannot borrow more) |
| liza@example.com | Borrower | a test phone on loan |
| paolo@example.com | Trusted borrower | approved, waiting for pickup |

The seeder refuses to run when `APP_ENV=production`.

### Scheduled job

`php artisan loans:refresh` flags overdue loans and cancels reservations nobody collected.
It is scheduled hourly. Locally run `php artisan schedule:work`; on a server add
`* * * * * php /path/to/artisan schedule:run` to cron (Task Scheduler on Windows).
Screens calculate "overdue" from dates, so they stay correct even if the job is not running.

### Tests

```sh
php artisan test
```

## Where things are

| Layer | Location |
|---|---|
| Business rules, transactions, locking, audit | `app/Services` |
| HTTP (thin controllers, validation, roles) | `app/Http`, `routes/web.php` |
| Screens | `resources/views` |
| Schema and demo data | `database/migrations`, `database/seeders` |

## Schema notes

* `users`, `categories`, `items`, `borrow_requests`, `borrow_items`, `audit_logs`, `settings`.
* `items.tracking`: `serialized` (one unit per tag), `quantity` (returnable pool), `consumable` (issued for good).
* Audit entries use `user_id` (actor), `action`, `target_type`, `target_id`, `created_at`, and
  `metadata_json` holding `before`, `after` and `notes`.

## Rules and edge cases

**Double booking**
* Every state change runs in one transaction, locking borrower, then request, then items (fixed order, retried on deadlock).
* SQLite has no row locks, so the database write lock is taken first.
* A unique `borrow_items.active_asset_id` stops one asset being checked out twice, even if code has a bug.
* Date ranges are inclusive: due on the 5th means bookable from the 6th.
* An item still out after its due date blocks all new bookings of it.

**Loans**
* Borrowers with overdue items or a suspended account cannot request or collect.
* The active-item limit counts pending, reserved and borrowed units (not consumables).
* Requests are auto-approved for trusted borrowers, or when no category in them needs approval (both can be switched off).
* Staff cannot approve, hand over or receive their own loans; a second custodian or admin must.
* Items cannot be collected before the pickup date or after the return date.
* Returning something never checked out, or returning twice, is refused.
* Damage or a missing accessory sends a serialized item to `maintenance`; lost marks it `lost`.
* Partial handover and partial return are supported; staff can release a line that will not be collected.

**Records**
* Items with loan history are retired, never deleted. Unused items are soft-deleted (their asset tag stays taken).
* `audit_logs` is append-only, enforced by database triggers. A database administrator can still drop triggers.
* CSV exports neutralise spreadsheet formulas in user text.
* The last active admin cannot be demoted or suspended.

## Not included

Self-registration, "forgot password" email, email/SMS reminders, loan extensions, barcode scanning.

## Before real use

Set `APP_ENV=production` and `APP_DEBUG=false`, serve over HTTPS with `SESSION_SECURE_COOKIE=true`,
create the admin with `php artisan app:create-admin` (no demo seed), and back up the database.
MySQL with binary logging may need `log_bin_trust_function_creators=1` to create the audit triggers.
