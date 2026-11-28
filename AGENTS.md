# Repository Guidelines

## Project Structure & Module Organization

`public/` is the web root: PHP pages live at its top level, the trips endpoint is in `public/api/`, and browser assets are in `public/js/` and `public/css/`. Shared database access, page helpers, and invoice calculations live in `lib/`. `data/schema.sql` and `data/seed.sql` define the starter SQLite database. `bin/reset-db.php` recreates it. There is currently no `tests/` directory.

## Build, Test, and Development Commands

Use PHP 8.2+ with `pdo_sqlite`. No build or dependency installation step is required.

```bash
php bin/reset-db.php             # Recreate data/app.sqlite from schema and seed data
php -S localhost:8000 -t public  # Serve the app at http://localhost:8000
find lib public bin -name '*.php' -exec php -l {} \;  # Syntax-check PHP files
```

The reset command deletes the current local database; save any data you need first. `data/app.sqlite` and `vendor/` are ignored by Git.

## Coding Style & Naming Conventions

Follow the surrounding file's formatting: PHP and JavaScript use four-space indentation, and PHP pages mix small PHP blocks with HTML templates. Use `snake_case` for PHP functions and database columns, and descriptive lowercase filenames such as `load_report.php`. Bootstrap page and endpoint code through `lib/bootstrap.php`; keep reusable calculations in `lib/`. Escape dynamic HTML with the existing `h()` helper and use prepared statements for values supplied by users. No formatter or linter configuration is present.

## Testing Guidelines

There is no automated test framework or coverage target. Before submitting a change, run the PHP syntax check above, reset the database, and exercise the affected page or API route locally. For billing changes, verify invoice totals and the 1C export with the seed data. If you add automated tests, place them under `tests/` and document the command needed to run them.

## Commit & Pull Request Guidelines

This repository has no commits yet, so no established commit message convention exists. Use short, imperative subjects that describe the change, for example `Fix invoice total calculation`. In a pull request, describe the behavior changed, how you checked it, and any database or seed-data impact. Include screenshots for visible UI changes and link the relevant issue when one exists.
