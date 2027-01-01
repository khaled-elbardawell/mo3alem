# Mo3alem project conventions

Read `PROJECT_CONTEXT.md` before project work and `README.md` for setup and the directory map. Inspect the live code and `git status`; preserve unrelated user changes. These project rules supplement the Laravel Boost guidelines.

## Ownership and placement

- Use `Admin`, `Teacher`, `Site`, and `General` inside application layers. Match lowercase audience directories in Blade and application configuration.
- `Admin` owns platform administration; `Teacher` owns saved resources and the teacher workspace; `Site` owns public pages, redirects, and guest/student participation; `General` owns shared infrastructure and utilities.
- Keep shared Eloquent models in `app/Models`, authorization policies in `app/Policies`, and framework providers in `app/Providers`. Do not move model identities or bypass automatic policy discovery casually.
- Put web routes in `routes/admin.php`, `teacher.php`, `site.php`, or `general.php`. `routes/web.php` only loads those files under the existing web middleware. Keep versioned token API routes in `routes/api.php`.
- Place owner-specific HTML detail controllers in `app/Http/Controllers/Teacher/Workspace`; saved-resource JSON controllers live directly in `Teacher`.
- Views use `admin.*`, `teacher.*`, `site.*`, or `general.*`. Anonymous components remain discoverable under `resources/views/components/{admin,teacher,site,general}`.
- Keep Laravel/package config files at the config root. Application keys use `admin.*`, `teacher.*`, `site.*`, or `general.*`; never introduce a custom configuration loader.

## Design and compatibility

- Keep controllers focused on HTTP orchestration, Form Requests on validation, policies on authorization, and services/actions on reusable operations. Prefer constructor injection.
- Extract meaningful duplication and cohesive responsibilities. Do not create generic base services, repository wrappers, or one-implementation interfaces without a concrete need.
- Shared services must not depend on audience services or HTTP controllers. Services must not depend on controllers.
- Preserve named routes, URLs, ownership checks, resource versions, browser storage keys, and JSON response contracts unless the task explicitly changes them. `user.*` route names are retained compatibility contracts.
- Use `teacher.resource_limits.*` for saved-resource quotas and `general.rate_limits.*` for request budgets. Keep corresponding UI configuration and tests consistent.
- Use the shared `Site/ToolAuthRedirectController` and `site.tools.auth_redirects` for tool authentication handoffs.
- Never make private QR logos, certificate backgrounds, or smart-board assets public to simplify a view.
- Teachers and administrators share personal teaching capabilities through `User::canUseTeacherWorkspace()`. Keep `isTeacher()` as an exact role check for account management/legacy setup links. Administrator teaching access must still enforce ownership, account state, and resource quotas; never add a blanket administrator bypass to teacher resource policies. Personal resource pages use the teacher layout, while administration remains separate.
- Email verification and invitation delivery are disabled. New teacher accounts use an administrator-supplied confirmed password; existing accounts with unverified email remain usable. Use policies and the tool configuration `canSave` flag for save authorization, never the informational email verification flag. Preserve ownership, suspension, and temporary-password requirements.
- Write source comments, PHPDoc, and developer documentation in English. Keep Arabic product copy, validation messages, and RTL behavior unchanged unless requested. Interface and seed copy omit shadda (U+0651); preserve other diacritics and user-entered values.

## Verification and documentation

- Use the relevant skill and Boost `search-docs` before edits. Inspect sibling files before choosing an implementation pattern.
- Run affected Pest tests and JavaScript tests for changed frontend logic. Run the full PHP suite for changes crossing application layers, plus a Vite build for moved Blade references.
- Check route/config/view caching after reorganizing routes, providers, Blade templates, or configuration. Use isolated test cache paths so local environment caches do not leak into tests.
- Format changed PHP using `php vendor/bin/pint --dirty --format agent`.
- Keep test databases isolated. Do not run seeders, destructive migrations, or `composer run setup` against an existing environment as a verification shortcut.
- Update the affected parts of `README.md` and `PROJECT_CONTEXT.md`; distinguish verified results from historical checks. Do not keep an ever-growing chronological task log.
- Keep project-specific Boost guidance in this file so it can be included when Boost regenerates agent instructions. Do not edit generated framework skills to encode application paths.
