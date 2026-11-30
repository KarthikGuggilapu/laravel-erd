# Laravel ERD

Interactive, column-level database Entity-Relationship Diagram (ERD) and schema inspector for Laravel applications.

Laravel ERD statically scans your application's **migrations** and **Eloquent models**, builds a lightweight JSON registry in `storage/erd/`, and renders an interactive browser diagram showing tables, columns, indexes, foreign keys, and Eloquent relationships with exact **column-to-column** connections.

> **Status:** Early development (`v0.0.1`) — distributed directly via GitHub (not yet published on Packagist).

---

## What Is This Package & How Does It Help Laravel Developers?

Understanding a growing Laravel codebase often means jumping back and forth between dozens of migration files and Eloquent model classes just to answer basic questions: *"Which table owns this foreign key?"*, *"Did I add an Eloquent relationship for this column?"*, or *"Are my migrations and models out of sync?"*

Laravel ERD solves this by giving you an instant visual and structural overview of your schema:

- **No live database required for parsing:** Statically analyzes `database/migrations` and `app/Models`, so it works even before migrations are run (and also detects `ran` / `pending` status and batch numbers when a database connection is available).
- **Both Database Foreign Keys & Eloquent Relations:** Renders **both** migration foreign-key constraints and Eloquent model relationships (`belongsTo`, `hasOne`, `hasMany`, `belongsToMany`, `hasOneThrough`, `hasManyThrough`, `morphOne`, `morphMany`, `morphTo`, `morphToMany`, `morphedByMany`).
- **Exact Column-to-Column Wiring:** Connects specific source columns to target columns (e.g., `orders.buyer_id → users.id` and `orders.seller_id → users.id` as distinct wires rather than collapsing them into a single table-to-table line).
- **Schema Drift & Sync Visibility:** Automatically cross-checks migrations against models and labels every relation as:
  - `matched` — backed by both a DB foreign key and an Eloquent relationship
  - `database_only` — foreign key exists in migrations, missing in Eloquent models
  - `model_only` — Eloquent relationship exists in a model, no DB foreign key in migrations
- **Interactive Canvas & Inspector:**
  - **Detailed** and **Simple** view modes, **Relational / Non-relational / All** table filters, and **All / FK / Model / Matched** wire filters
  - Drag-and-drop cards with persistent layout saving (`storage/erd/layout.json`), **Auto Layout** reset, zoom (`40%`–`180%`), and pan
  - Table Inspector showing columns (`PK`, `FK`, `UQ`, `NULL` badges), indexes, migration history, model traits/`$fillable`/`$casts`, and relation details
  - One-click **Export SVG** and **Export JSON**
- **Safe by Default:** Automatically disabled when `APP_ENV=production` unless explicitly enabled.

---

## Requirements & Compatibility

| Dependency | Supported Versions |
|---|---|
| **PHP** | `^8.2` (PHP 8.2, 8.3, 8.4+) |
| **Laravel** | `11.x`, `12.x`, `13.x` |
| **Composer** | `2.x` |
| **Git** | Required for GitHub VCS installation |

---

## Installation from GitHub

Follow these steps from the **root directory of your Laravel application**.

### Step 1: Add the GitHub Repository to `composer.json`

Open your Laravel project's `composer.json` and add the `repositories` entry:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/KarthikGuggilapu/laravel-erd"
        }
    ]
}
```

> If your `composer.json` already has a `"repositories"` array, append the `{"type": "vcs", "url": "https://github.com/KarthikGuggilapu/laravel-erd"}` object to that existing array.

### Step 2: Install the Package via Composer

Run:

```bash
composer require karthikguggilapu/laravel-erd:dev-main
```

Composer will clone the package from GitHub into `vendor/karthikguggilapu/laravel-erd` and Laravel will auto-discover `KarthikGuggilapu\LaravelErd\ErdServiceProvider`.

> **Updating later:** Run `composer update karthikguggilapu/laravel-erd` followed by `php artisan erd:refresh`.

---

## Project Setup

### Step 1: Initialize & Scan Your Application

Run the install command from your Laravel project root:

```bash
php artisan erd:install
```

This creates `storage/erd/` and performs an initial scan of your migrations, models, relationships, and table history.

### Step 2: Publish Configuration (Optional)

If you want to customize routes, middleware, scan paths, or storage location, publish the config file:

```bash
php artisan vendor:publish --tag=erd-config
```

This creates `config/erd.php`:

```php
<?php

return [
    'enabled' => env(
        'ERD_ENABLED',
        env('APP_ENV', 'production') !== 'production'
    ),

    'route' => [
        'prefix' => 'erd',
        'middleware' => [],
    ],

    'storage' => [
        'path' => storage_path('erd'),
    ],

    'paths' => [
        'migrations' => database_path('migrations'),
        'models' => [app_path('Models')],
    ],
];
```

### Step 3: Environment Flag (`.env`)

By default, Laravel ERD is **enabled automatically** in local/non-production environments and **disabled** in `production`.

To set it explicitly in `.env`:

```env
# Local development
ERD_ENABLED=true

# Production (recommended)
ERD_ENABLED=false
```

### Step 4: Open the ERD in Your Browser

Start your Laravel development server:

```bash
php artisan serve
```

Then open:

```text
http://127.0.0.1:8000/erd
```

*(If you changed `route.prefix` in `config/erd.php`, replace `/erd` with your configured prefix.)*

---

## Artisan Commands & Usage

### 1. `erd:install`

Initializes the `storage/erd/` registry directory and runs a full schema scan (migrations, models, relations, and table history).

```bash
php artisan erd:install
```

**When to use:** Right after installing the package in a Laravel project.

---

### 2. `erd:refresh`

Re-scans your migrations and Eloquent models and updates all registry JSON files (`migrations.json`, `models.json`, `relations.json`, `history.json`, and `metadata.json`).

```bash
php artisan erd:refresh
```

**When to use:** Whenever you add, edit, or delete migrations or Eloquent model relationships. *(You can also trigger the exact same refresh directly from the UI by clicking **Analyze Schema** / **Refresh**.)*

---

### 3. `erd:uninstall`

Safely verifies that the configured `storage.path` is owned by Laravel ERD and deletes the generated registry files.

```bash
# Prompts for confirmation before deleting
php artisan erd:uninstall

# Deletes immediately without confirmation prompt
php artisan erd:uninstall --force
```

**When to use:** Before removing the package from your project, or to wipe generated registry data cleanly.

---

## How the Registry Works

Laravel ERD stores analyzed metadata in `storage/erd/` (your migrations and models always remain the single source of truth):

```text
database/migrations/*.php ──▶ MigrationScanner ──┐
                                                 ├──▶ RelationScanner ──▶ storage/erd/*.json ──▶ /erd UI
app/Models/**/*.php       ──▶ ModelScanner     ──┘
```

Generated files in `storage/erd/`:

- `metadata.json` — package version and timestamps
- `migrations.json` — parsed tables, columns, indexes, foreign keys, and migration status
- `models.json` — parsed Eloquent models, traits, `$fillable`, `$casts`, and relations
- `relations.json` — normalized column-to-column links (`matched`, `database_only`, `model_only`)
- `history.json` — per-table aggregated migrations, models, and relations
- `layout.json` — saved manual card positions from dragging tables on the canvas

---

## HTTP Endpoints

When `erd.enabled` is `true`, the package registers the following routes under `config('erd.route.prefix')` (default `/erd`) using `web`, any custom `config('erd.route.middleware')`, and `EnsureErdEnabled`:

| Method | URI | Name | Description |
|---|---|---|---|
| `GET` | `/erd` | `erd.index` | Renders the interactive ERD interface |
| `POST` | `/erd/refresh` | `erd.refresh` | Re-runs full schema analysis and returns updated registry JSON |
| `POST` | `/erd/layout` | `erd.layout` | Saves or resets manual table card positions in `layout.json` |

---

## Local Package Development (Contributors Only)

> **Normal Laravel application developers should skip this section** and use the GitHub VCS installation above.

If you are contributing to `laravel-erd` itself and want to test local changes inside a separate Laravel app on the same machine:

1. In your test Laravel app's `composer.json`, add a Composer `path` repository:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-erd"
        }
    ]
}
```

2. Require the local package:

```bash
composer require karthikguggilapu/laravel-erd:@dev
```

3. Run tests inside `laravel-erd`:

```bash
composer install
composer test
```

---

## Troubleshooting

- **Composer cannot find `karthikguggilapu/laravel-erd`:**
  Make sure the `"repositories"` block with `"type": "vcs"` and `"url": "https://github.com/KarthikGuggilapu/laravel-erd"` is in your project's `composer.json`, then run:
  ```bash
  composer clear-cache
  composer require karthikguggilapu/laravel-erd:dev-main
  ```
- **`/erd` returns 404:**
  Ensure `APP_ENV` is not `production` (or set `ERD_ENABLED=true` in `.env`), then clear cached config and routes:
  ```bash
  php artisan optimize:clear
  php artisan erd:refresh
  ```
- **Schema changes are not showing up:**
  Run `php artisan erd:refresh` or click **Analyze Schema** in the top toolbar.

---

## License

Laravel ERD is open-sourced software licensed under the [MIT License](LICENSE).
