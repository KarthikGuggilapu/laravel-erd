# Changelog

All notable changes to `karthikguggilapu/laravel-erd` will be documented in this file.

## Unreleased

### Added
- Shared `SchemaAnalyzer` pipeline used consistently across `erd:install`, `erd:refresh`, and `POST /erd/refresh`.
- Exact column-to-column relation wiring in Detailed view, plus multi-wire lane separation so multiple FK and Eloquent relations between two tables never overlap into a single wire.
- Self-referencing relation rendering (e.g. `categories.parent_id -> categories.id`).
- Persistent card layout saving via `POST /erd/layout` (`layout.json`) and reset layout support.
- Per-block migration scoping (`Schema::create` / `Schema::table`), `foreignIdFor()`, `morphs()`, `onDelete`/`onUpdate` action extraction, and migration execution status/batch detection when a database connection is available.
- Laravel 11+ `casts()` method extraction, clean trait-only extraction, and full Eloquent relation key mapping (`through` and `morph` relations).
- Automated PHPUnit / Orchestra Testbench test suite.
- Client-side SVG and JSON schema export.

### Changed
- Migrated package namespace from `YourVendor\LaravelErd` to `KarthikGuggilapu\LaravelErd`.
- Updated `routes/web.php` to honor `config('erd.route.middleware')` alongside `web` and `EnsureErdEnabled`.
- Unified `history.json` structure (`tables`) across `RegistryManager` and `SchemaAnalyzer`.
- Consolidated frontend JavaScript overrides in `resources/views/index.blade.php`.

## 0.0.1

- Initial early development release with migration/model/relation scanners, JSON registry, Artisan commands, and interactive ERD UI.
