# Mo3alem

Mo3alem is an Arabic, right-to-left teaching platform built with Laravel and Blade. It combines classroom tools, a teacher workspace, and an administration panel.

## Features

- Seven classroom tools: name wheel, QR codes, certificates, short links, smart board, typing trainer, and a browser-based screen recorder/editor.
- Teacher workspaces for classrooms, students, CSV/XLSX imports, saved resources, and typing challenges.
- Administration for accounts, passwords, templates, advertising, operational analytics, FAQs, an editable privacy policy, SEO, footer links, and API clients.
- Fortify authentication, Google sign-in through Socialite, and a versioned Sanctum-protected account provisioning API.

The interface and user-facing messages remain Arabic. Source documentation and comments are written in English.

## Requirements

- PHP 8.3 or later within the Composer constraints, Composer 2, and the extensions required by `composer check-platform-reqs`.
- Node.js compatible with the installed Vite version (`^20.19.0 || >=22.12.0`), and npm.
- MySQL for the normal application environment. The test suite uses an isolated SQLite database in memory; enable `pdo_sqlite` for tests.
- Writable `storage` and `bootstrap/cache` directories.

The application uses Laravel 13, Fortify 1, Socialite 5, Sanctum 4, Tailwind CSS 4, Pest 4, PhpSpreadsheet, and Mediabunny. Consult [composer.lock](composer.lock) and [package-lock.json](package-lock.json) for exact installed versions.

## Local setup

Run these commands from the repository root:

```sh
composer install
npm ci --ignore-scripts
```

Copy `.env.example` to `.env` if an environment file does not already exist. On PowerShell:

```powershell
Copy-Item .env.example .env
```

Set `APP_NAME`, `APP_URL`, database credentials, and mail settings for your environment. Create the configured database before migrating. Keep `APP_ENV=local` during development; search indexing is enabled only in production.

```sh
php artisan key:generate --no-interaction
php artisan migrate --no-interaction
php artisan db:seed --class=PrivacyPolicySeeder --no-interaction
php artisan storage:link --no-interaction
npm run build
composer run dev
```

`composer run dev` starts the Laravel server, queue listener, and Vite development server. With Laragon already serving PHP, run `npm run dev` for frontend development instead. Use the address shown by your local server or configured in Laragon.

Create the initial administrator using the interactive command. It asks for a password instead of exposing it in shell history:

```sh
php artisan admin:create admin@example.com --name="Administrator"
```

The command can also promote an existing account; use the intended email address. Demo seeding is optional and should only target a disposable development database. `composer run setup` is a first-install shortcut that installs dependencies, generates a key, migrates, and builds assets; do not use it as a routine check on an existing environment.

## Code organization

Application layers use four audience/responsibility groups:

| Group | Responsibility |
| --- | --- |
| `Admin` / `admin` | Platform administration and administrative operations |
| `Teacher` / `teacher` | Teacher-owned classrooms, saved resources, and workspace operations |
| `Site` / `site` | Public pages, tool entry points, redirects, and guest/student participation |
| `General` / `general` | Shared authentication, API infrastructure, responses, and reusable utilities |

```text
app/
  Http/
    Controllers/{Admin,Teacher,Site,General}/
    Requests/{Admin,Teacher,Site,General}/
    Middleware/{Admin,Teacher,Site,General}/
    Resources/Teacher/
    Responses/General/
  Services/{Admin,Teacher,Site,General}/
  Actions/General/                 Authentication and account provisioning
  Enums/{General,Site}/
  Support/General/
  Console/Commands/{Admin,Teacher}/
  Data/General/
  Exceptions/General/
  Notifications/General/
  Rules/Teacher/
  View/Composers/Site/
  Models/                         Shared persistence and stable model identities
  Policies/                       Laravel policy discovery
  Providers/                      Framework registration and bootstrapping
resources/views/
  admin/                          Includes admin/layouts
  teacher/                        Includes teacher/layouts
  site/                           Includes site/layouts and public tools
  general/                        Shared layouts, authentication, and profile
  components/{admin,teacher,site,general}/
config/
  admin/pagination.php
  teacher/dashboard.php
  teacher/resource_limits.php
  site/tools.php
  general/rate_limits.php
  *.php                           Laravel and package configuration
routes/
  web.php                         Loads the four web route files
  admin.php
  teacher.php
  site.php
  general.php
  api.php                         Versioned, token-authenticated API
  console.php                     Scheduled tasks
```

Models and policies remain in Laravel's standard directories. They serve multiple audiences, and preserving model names keeps factory discovery, policy discovery, and stored polymorphic identities compatible. Providers also keep their conventional location. Use a domain directory only when it has a real responsibility; do not add empty counterparts just for symmetry.

Framework configuration such as `auth.php`, `database.php`, `fortify.php`, and `services.php` stays at the config root because Laravel and packages consume those keys. Application settings use native nested configuration, for example `config('teacher.resource_limits.qr_codes')` and `config('general.rate_limits.qr-code-creation.minute')`.

Each teacher or administrator can save up to ten dynamic QR codes and five static QR codes independently. The limits use `teacher.resource_limits.dynamic_qr_codes` and `teacher.resource_limits.qr_codes`. Inactive and expired codes count toward their quota; deleting a code frees a slot, and existing codes remain editable at capacity. Static preview and download do not consume a saved-code slot.

Existing public URLs and route names, including `user.competitions.*` and `user.short-links.*`, remain stable. These route names describe an existing browser contract even though their controllers now live in `Teacher/Workspace`.

## Finding the right file

| Change | Start here |
| --- | --- |
| Public page or classroom tool | [Site controllers](app/Http/Controllers/Site), [site views](resources/views/site), corresponding `resources/js` module |
| Homepage tool cards | [Homepage](resources/views/site/home.blade.php), [card component](resources/views/components/site/tool-card.blade.php), [decorative previews](resources/views/components/site/tool-card-preview.blade.php) |
| Teacher dashboard | [DashboardController](app/Http/Controllers/Teacher/DashboardController.php), [DashboardService](app/Services/Teacher/DashboardService.php) |
| Saved-resource API | [Teacher controllers](app/Http/Controllers/Teacher), [Teacher requests](app/Http/Requests/Teacher), [Teacher services](app/Services/Teacher) |
| Classroom roster/import | `Teacher/Classrooms/RosterController`, `ClassroomRosterService`, `StudentImportService` |
| Administration | [Admin controllers](app/Http/Controllers/Admin), [admin views](resources/views/admin) |
| FAQs | [FaqController](app/Http/Controllers/Admin/FaqController.php), [Faq](app/Models/Faq.php), [public FAQ page](resources/views/site/faqs.blade.php), [FAQ administration](resources/views/admin/faqs) |
| Privacy policy | [Admin controller](app/Http/Controllers/Admin/PrivacyPolicyController.php), [public controller](app/Http/Controllers/Site/PrivacyPolicyController.php), [PrivacyPolicySeeder](database/seeders/PrivacyPolicySeeder.php) |
| Login, signup, profile | [General actions](app/Actions/General), [FortifyServiceProvider](app/Providers/FortifyServiceProvider.php), [general views](resources/views/general) |
| Request throttling | [RateLimitServiceProvider](app/Providers/RateLimitServiceProvider.php), [rate limit configuration](config/general/rate_limits.php) |
| Tool login handoff | [ToolAuthRedirectController](app/Http/Controllers/Site/ToolAuthRedirectController.php), [tool configuration](config/site/tools.php) |

Keep controllers responsible for HTTP orchestration, Form Requests for input validation, policies for access control, and services/actions for application operations. Use dependency injection and reuse existing services and Blade components. Extract actual duplication; avoid adding interfaces or repository wrappers without a concrete boundary that needs them.

The homepage directory starts with `صفوفي` for guests and signed-in visitors. Its existing protected classroom URL sends guests through login and restores the classroom destination afterward. Signed-in teachers and administrators enter their personal classroom workspace directly. The visible `أدوات المعلم` heading and introductory sentence appear above all eight directory cards, without a search bar, category filters, or tool count.

The shared header links to Home, Tools, About (`/about`), and FAQs (`/faqs`). The compact dark-navy footer links to About, FAQs, and the privacy policy. Footer icons follow the saved visibility and order under Site Settings; administrators can hide or show each link without deleting it. The footer centers and wraps its content on mobile. The homepage platform cards use RTL order: Enjazzy, Mahak, Computer Teacher.

Administrators can switch between `لوحة الإدارة` and `لوحة المعلم` from desktop/mobile navigation and the workspace sidebars. Both workspaces list navigation links directly without category headings. Their personal classrooms, students, challenges, and saved works remain scoped to their account, with the same account-state checks and quotas as teachers. Administration remains restricted to Admin accounts, and the default administrator login destination remains `/admin`. Use `User::canUseTeacherWorkspace()` for teaching access and exact `isTeacher()`/`isAdmin()` checks for account-role identity.

Each classroom allows at most 60 active students, including manual additions, attached students, CSV/XLSX imports, and restored students. At capacity, the classroom page displays a notice and disables addition/import controls until a place is available. The limit applies equally to teachers and administrators. Classroom and student tables show edit and delete/remove actions directly; destructive actions retain confirmation prompts. Removing a student from a classroom only detaches that association. Classroom detail pages omit the typing-challenge shortcut; challenges remain available from teacher navigation.

Administrators create teachers with a password and confirmation, and can set a replacement password from account editing. No invitation or email confirmation is required for new or existing accounts. Leaving password fields blank keeps the current password; setting a new password ends existing sessions and invalidates old setup links. Email-based password recovery remains disabled.

Password fields share `components/general/password-field.blade.php` and `resources/js/common/password-visibility.js`. Each field starts masked and has an accessible eye button to show or hide its value independently. This includes account forms, student challenge entry, and Wi-Fi passwords in the QR tool.

## Verification

```sh
php artisan test --compact tests/Feature/DashboardTest.php
php artisan test --compact tests/Feature/PrivacyPolicyTest.php
php artisan test --compact
npm run test:js
npm run build
php vendor/bin/pint --dirty --format agent
php artisan route:list --except-vendor --no-interaction
```

The Feature suite uses `LazilyRefreshDatabase`, SQLite `:memory:`, array cache/session/mail, and synchronous queues. Never point it at the application database. Architecture tests guard dependency direction and policy discovery; authentication and throttling tests protect the shared refactoring boundaries.

Optional Chromium checks are in `tests/js/*-browser.test.js`. They use an available Playwright installation; `PLAYWRIGHT_MODULE_PATH` and `BROWSER_EXECUTABLE_PATH` can select it. Some tests require HTML fixtures generated from Feature tests. See [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) for the fixture switches and behavior-specific test map. The normal `npm run test:js` command runs the pure JavaScript suite without a browser.

## Runtime and deployment notes

- Configure Google OAuth using `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI`. The callback must match the configured application URL.
- Serve the `public` directory, set `APP_ENV=production` and `APP_DEBUG=false`, and configure a correct canonical `APP_URL` in production.
- Rebuild optimized autoloading after moving PHP classes: `composer dump-autoload --no-interaction`. Clear stale config, route, and compiled view caches before rebuilding deployment caches.
- Run migrations through the deployment process, build Vite assets, and use `config:cache`, `route:cache`, and `view:cache` for production. Restart long-lived workers after deploying PHP changes.
- The FAQ migrations preserve the 14 original homepage questions in the database. Administrators manage them under `/admin/faqs`; published questions appear on the standalone `/faqs` page in ascending display order, then ID. Edits take effect on the next FAQ page request. Deletion is permanent and confirmed in the interface. `FaqSeeder` is optional and only initializes an empty FAQ table; normal page requests never restore deleted questions.
- The public-copy migration removes shadda from stored FAQ, privacy-policy, and SEO text while preserving other diacritics and user data. Interface source and seed copy also omit shadda. Run the normal deployment migrations to apply this text cleanup to an existing installation.
- After applying the privacy policy migration, run `php artisan db:seed --class=PrivacyPolicySeeder --no-interaction`. This initializes Arabic policy content without replacing an existing policy or footer settings. The public page is `/privacy-policy`; administrators edit its Markdown content with formatting buttons and a server-rendered preview at `/admin/privacy-policy`. A dedicated publication timestamp changes only when the policy content changes.
- Run Laravel's scheduler every minute. It expires typing challenges and prunes transient metrics, tokens, and smart-board sessions. Multi-server scheduling requires an appropriate shared cache.
- Uploaded QR logos, certificate backgrounds, and smart-board assets are private and served through authorized controllers. Public campaign/template assets use the public disk.
- Browser drafts and recordings live on the current device. Screen recordings are not uploaded or synchronized to an account.

No database migration or dependency change is required for the directory reorganization. All existing resource limits, authorization rules, and Arabic interface text are preserved.

## Contributor and AI guidance

Read [AGENTS.md](AGENTS.md) before changing code, and [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) for the feature map and behavioral constraints. Project-specific Boost guidance is maintained in [.ai/guidelines/project-architecture.md](.ai/guidelines/project-architecture.md); reusable framework skills live in [.agents/skills](.agents/skills).

Update the relevant documentation when responsibilities, routes, configuration keys, or operational requirements change. Record commands actually run and distinguish them from checks that were not performed.
