# Tech Match Recommendation for HMS-desu-y

## Current stack detected in this repository

- Server-side rendering and routing are implemented as PHP pages (`index.php`, role dashboards, and module pages), so this is a **PHP monolith** with page-level controllers and inline templates.
- Database access uses PDO with MySQL (`db_connect.php`) and schema scripts are provided in SQL files (`health-desu.sql`).
- Frontend styling is mostly static CSS + Bootstrap loaded directly in PHP templates.
- Session-based authentication and role checks are handled in individual pages.

## Best-fit target tech (specific to this codebase)

Given your current architecture and likely team profile (PHP-first, LAMP-friendly, incremental delivery), the most suitable target is:

### Option A (recommended): Modernized PHP platform

- **Backend framework:** Laravel 11 (PHP 8.3)
- **Frontend:** Blade + Vite + Bootstrap 5 (or Tailwind if redesigning)
- **Database:** MySQL 8.0 (keep existing), Eloquent migrations replacing raw SQL files over time
- **Auth/RBAC:** Laravel Breeze/Jetstream + Spatie Permission
- **Queue & cache:** Redis
- **Files/reports:** Keep FPDF initially, move later to Snappy/Dompdf if needed
- **Infra:** Docker + Nginx + PHP-FPM + GitHub Actions

Why this is the best direct match:

1. Minimal rewrite risk from your procedural PHP pages to MVC controllers/views.
2. Preserves MySQL and existing domain model (patients/doctors/appointments/medical history).
3. Strong security defaults (CSRF, validation, password hashing, auth middleware).
4. Better maintainability than many standalone PHP scripts.

### Option B (only if you want a full platform leap): NestJS + React

- **Backend:** NestJS + TypeScript
- **Frontend:** React (Next.js)
- **Database:** PostgreSQL
- **API contract:** OpenAPI

Use this only if you can afford a larger migration and team upskilling. It is not the shortest path from your current code.

## Direct migration path (repo-specific)

### Phase 1: Stabilize current code (1-2 weeks)

- Centralize DB connection/config in environment variables.
- Standardize authentication guards (avoid per-page custom role checks).
- Add schema cleanup plan because current SQL file has mixed DDL/ALTER blocks that should be normalized.

### Phase 2: Laravel skeleton + shared DB (1 week)

- Create Laravel app in a new folder (`platform/`) in same repo.
- Connect Laravel to current MySQL database.
- Implement read-only modules first: dashboard stats, patient listing, appointment listing.

### Phase 3: Strangler rollout by module (4-8 weeks)

Migrate in this order:

1. Auth + user/role management
2. Appointments
3. Patients + doctor assignment
4. Medical history + lab + medicines
5. Notifications + reporting

Route legacy pages through old app while new routes are introduced module-by-module.

### Phase 4: Hardening (1-2 weeks)

- Add automated tests for critical clinical flows.
- Add audit logging for sensitive record updates.
- Add backup/restore and migration rollback runbooks.

## Prompt template for AI coding assistants (tailored to this repo)

```text
You are modernizing a PHP/MySQL hospital management monolith.
Current system uses procedural PHP pages, session auth, PDO MySQL access, and role-based dashboards.

Task:
1) Propose a Laravel-first migration for the following module: <MODULE_NAME>.
2) Keep compatibility with existing MySQL schema during transition.
3) Output:
   - target routes/controllers/models
   - data mapping from legacy tables
   - validation rules
   - RBAC middleware
   - phased rollout + rollback plan
   - test cases (happy path + security + role isolation)
4) Do not require big-bang rewrite.
```

## Final recommendation

For **this repository**, the best tech match is:

> **Laravel 11 + MySQL 8 + Blade/Vite + Redis + Docker**

This gives you the fastest path to professional structure, better security, and long-term maintainability without a risky full rewrite.
