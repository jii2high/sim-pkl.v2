# AGENTS.md

## Current state

- **No source code yet.** Project source belongs in this repo but isn't added; verified currently: `docs/`, `.opencode/skills/`, this file. No `composer.json`/`package.json`, nothing runnable, no build/test/lint pipeline or CI. Commands below are what the docs require creating (Milestone task 1.1, TRD §20); don't assume they work yet.
- **Source of truth in `docs/`, written in Indonesian.** `docs/PRD.md` (v6, product; `BR-xx` business rules, `AC-xx` acceptance criteria, everything is MVP); `docs/TRD.md` (v2.0, technical; `KT-xx` decisions, `[ASUMSI]` temporary, `[VERIFIKASI]` check version on install); `docs/DESIGN.md` (UI/visual, YAML token frontmatter); `docs/schema.sql` (MySQL 8.4 reference; **implement via Laravel migrations, do not run directly**); `docs/Milestone.md` (execution plan M1→M9); `docs/school-assets/` (real school letters + logo; real school samples win).
- **Precedence:** product conflict → PRD wins; technical conflict → TRD wins. `BR/AC/KT/Mx.y-n` IDs stable: never reused, deleted not replaced, new IDs appended to end of series. Schema changes requested by TRD recorded in TRD §6.4.

## Planned stack (not scaffolded yet)

- Modular-monolith **Laravel 13** + **React + TypeScript + Inertia** (no SSR), Fortify, Wayfinder, Vite, Pest, Larastan, Pint, ESLint, Prettier, `tsc`. PHP 8.4, Node LTS, **MySQL 8.4** InnoDB `utf8mb4`. `spatie/laravel-permission`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `endroid/qr-code`, `laravel-lang/lang`. `[VERIFIKASI]` Laravel 13 version minimums; `[ASUMSI]` flagged items.
- KT-08, intentionally NOT used: Horizon, Octane, Reverb/Echo, Web Push, Scout, LibreOffice, HTMLPurifier, Spatie ActivityLog (custom audit), Spatie Teams (own active-role), Telescope in prod. Single `queue:work` + one cron; no WebSockets; session driver `database`; queue/cache `database` in dev → Redis pre-deploy; mail `log` in dev. Nothing hardcodes a driver (`env`).
- **Code in English; URLs + UI text in Indonesian; locale `id`, Faker `id_ID`.** Timezone `Asia/Jakarta`; `DATETIME` not `TIMESTAMP`; DB session `+07:00`; `SESSION_LIFETIME=60`. No NIK column (BR-99).
- **KT-01:** business invariants enforced by MySQL constraints + `SELECT … FOR UPDATE`, never Redis/`Cache::lock`/queue; truth in DB. **Authorization always server-side**; masking in `Resource`; no `DB::raw` without permission. **Audit `audit_logs` append-only** (INSERT/SELECT only), written inside same transaction.

## Architecture (TRD §3, §5, §10)

- `Route → Middleware → Controller (thin) → FormRequest (validation + authorize→Policy) → Action → Model/Service → Resource → Inertia page`.
- **One business action = one `Action` class = one `DB::transaction`.** `app/Actions/<Modul>/…` is the **only place business status/data changes**; writes history + audit inside tx; notifications + jobs dispatched `afterCommit`. Policy holds data-scope rules; Spatie holds roles/permissions.
- Status machines are **backed enums synced with migrations**, exact values from PRD; `allowedTransitions()`; one Action per transition; **only classes in `app/Actions\Application` may call status setters** (arch test); **no 5-TTD rollback/reset**; `Legit`, `Selesai` derived, not stored statuses.

## Commands (must exist; not runnable in repo yet)

Per task, run only targeted tests: `php artisan test --group=AC-xx` or `--filter`. **Do not run full `composer ci:check` per task.**

**`composer ci:check`** — single gate, CI (GitHub Actions + MySQL service), order (TRD §20.5; may tune order, may not drop steps without editing TRD):
Pint `--test` → Larastan → ESLint + Prettier `--check` + `tsc --noEmit` → DESIGN linter `npx @google/design.md lint` (+ contrast) → `composer audit` + `npm audit` → Pest (**all** groups incl. `concurrency`) → `app:ac-coverage` → `npm run build`. `composer.lock`/`package-lock.json` committed.

**`app:ac-coverage` (KT-22)** — every test embeds AC id (`it('AC-15: …')->group('AC-15')`); reads AC definitions (`- AC-xx (BR-xx)` / `- AC-xx (§x)`) from PRD §6 + TRD §2.2; changelog mentions don't count; **fails if any AC uncovered**; cumulative vs `config/ac-milestones.php` `current` (only ACs of milestone ≤ current required; all 67 at M9).

**Concurrency** (`concurrency` group): real MySQL (not SQLite), two real processes/connections; NOT `RefreshDatabase`; `DatabaseMigrations`/explicit cleanup.

**Arch tests** (Pest `arch`): no status setter outside `Actions\Application`; no `DB::raw` without permission; enum↔migration sync; no write path to locked formulir/skema.

**Seeders:** `BaseSeeder` + `DevSeeder` orchestrate only `Base/*` + `Dev/*`; each task adds own seeder in those folders; `Base` prod-safe; `Dev` local-only (denied in prod).

## Workflow (docs/Milestone.md §0)

- **Linear release M1→M9;** previous milestone's gate is prerequisite.
- **One owner per AC / Action / table / page / UI component / doc template;** other tasks use it, never modify; tabbed pages split into per-task tab components; don't touch other tasks' files.
- **Per-task work = targeted tests only.** **End-of-milestone gate** (once): `composer ci:check` green + screen-capture UI verification via **REA**; then bump `config/ac-milestones.php → current`, then next milestone.
- **Notifications:** infrastructure + `config/notifications.php` owned by task 1.6; a task owning an Action wires its notifications (test with fake), doesn't rebuild infra.
- **Migrations:** schema `docs/schema.sql` reference; migrations; no destructive migration without tested rollback; sessions cleared on recovery; `php artisan migrate --force --database=migrate` in release; `migrate:status` check.
- Docs + school assets live in `docs/`, `docs/school-assets/`; letters/templates use those real samples. Letter numbers, kop surat, etc. in Milestone §1.

## Repo-local OpenCode

- `.opencode/skills/<name>/SKILL.md` auto-discovered; frontmatter `name` + `description`, optional `license`; instructions not code; no codegen. Match existing style when editing.
- `codebase-design` (+ `DEEPENING.md`, `DESIGN-IT-TWICE.md`, `agents/openai.yaml`); `frontend-design` (+ `LICENSE.txt`). `frontend-design` applies to UI, but **`docs/DESIGN.md` is authoritative for this product**; `codebase-design` vocabulary applies to module design.
