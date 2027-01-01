# Mo3alem project context

Last reviewed: **2026-12-31**. This document describes the application and its maintenance boundaries. Confirm behavior against current code and tests before editing. Setup and directory examples live in [README.md](README.md); contribution rules live in [AGENTS.md](AGENTS.md) and [.ai/guidelines/project-architecture.md](.ai/guidelines/project-architecture.md).

## Architecture

Mo3alem is an Arabic RTL application using Laravel controllers, Form Requests, policies, services/actions, Eloquent, Blade, and JavaScript ES modules. It does not use React, Vue, or Livewire. Installed versions are recorded in the Composer and npm lockfiles.

The four responsibility groups appear inside Laravel layers:

| Group | Entry points | Application logic | Views |
| --- | --- | --- | --- |
| Admin | `Http/Controllers/Admin`, `Http/Requests/Admin` | `Services/Admin` | `admin`, `components/admin` |
| Teacher | `Http/Controllers/Teacher`, `Http/Requests/Teacher` | `Services/Teacher` | `teacher`, `components/teacher` |
| Site | `Http/Controllers/Site`, `Http/Requests/Site` | `Services/Site` | `site`, `components/site` |
| General | `Http/Controllers/General`, `Http/Requests/General` | `Actions/General`, `Services/General`, `Support/General` | `general`, `components/general` |

All PHP paths above are relative to `app/`; view paths are relative to `resources/views/`. Ownership describes the main responsibility, not an authorization shortcut: public participation can still require a session token, and teacher resources always enforce ownership.

- Shared models remain in `app/Models`; policies in `app/Policies`. Stable model namespaces preserve Eloquent relationships, factory discovery, policy discovery, and persisted polymorphic types such as Sanctum token owners.
- `app/Enums/General` contains account and QR enums; `app/Enums/Site` contains advertising, footer platform, and SEO page enums. `app/Support/General/UtcDateTime.php` handles UTC input normalization.
- `AppServiceProvider` owns lazy-loading protection and the footer view composer. `FortifyServiceProvider` owns authentication integration. `RateLimitServiceProvider` owns named application request budgets.
- `routes/web.php` loads `site.php`, `general.php`, `teacher.php`, and `admin.php` under Laravel's existing web middleware. `routes/api.php` retains the versioned token API. `bootstrap/app.php` registers middleware and exception handling.
- `Teacher/Workspace` controllers render saved-resource detail pages. The other teacher resource controllers exchange JSON. Legacy `user.*` route names and all existing public URLs remain intentional compatibility contracts.
- Laravel/package settings retain their root config keys. Native nested application configuration lives in `config/admin`, `config/teacher`, `config/site`, and `config/general`.

## Feature entry points

| Feature | URL / route name | Main files |
| --- | --- | --- |
| Tool directory | `/` / `home` | `Site/HomeController`, `site/home.blade.php` |
| Name wheel | `/tools/wheel` / `tools.wheel` | `Site/WheelController`, `site/tools/wheel.blade.php`, `resources/js/wheel` |
| QR codes | `/tools/qr` / `tools.qr` | `Site/QrToolController`, `Teacher/QrCodeController`, `resources/js/qr-tool.js` |
| Certificates | `/tools/certificates` / `tools.certificates` | `Site/CertificateToolController`, `Teacher/CertificateController`, `resources/js/certificate-*.js` |
| Short links | `/tools/short-url` / `tools.short-url` | `Site/ShortUrlToolController`, `Teacher/ShortLinkController`, `resources/js/short-links.js` |
| Smart board | `/tools/smart-board` / `tools.smart-board` | `Site/SmartBoardToolController`, `Teacher/SmartBoardController`, `resources/js/smart-board` |
| Typing | `/tools/typing-trainer` / `tools.typing-trainer` | `Site/TypingTrainerController`, `Teacher/TypingChallengeController`, `Site/TypingParticipationController`, `resources/js/typing-trainer` |
| Screen recorder/editor | `/tools/screen-recorder` / `tools.screen-recorder` | `Site/ScreenRecorderToolController`, `resources/js/screen-recorder` |
| Teacher dashboard | `/dashboard?section=...` / `dashboard` | `Teacher/DashboardController`, `Services/Teacher/DashboardService`, `teacher/dashboard.blade.php` |
| Classrooms and students | `/teacher/classrooms` / `teacher.classrooms.*` | `Http/Controllers/Teacher`, `Services/Teacher/ClassroomRosterService`, `teacher/classrooms` |
| Profile | `/profile` / `profile.edit` | `general/profile/edit.blade.php`, `Actions/General/Fortify/UpdateUserProfileInformation` |
| Administration | `/admin` / `admin.*` | `Http/Controllers/Admin`, `resources/views/admin` |
| FAQs | `/faqs` / `faqs.index`, `/admin/faqs` / `admin.faqs.*` | `Site/FaqController`, `Admin/FaqController`, `Models/Faq`, `site/faqs`, `admin/faqs` |
| About | `/about` / `about` | `Site/AboutController`, `site/about.blade.php` |
| Privacy policy | `/privacy-policy`, `/admin/privacy-policy` | `Site/PrivacyPolicyController`, `Admin/PrivacyPolicyController`, `Models/SiteSetting`, `PrivacyPolicySeeder` |

## Authentication and authorization

- `User` uses soft deletes and does not implement `MustVerifyEmail`. Roles are `User`, `Teacher`, and `Admin`; statuses are `Active` and `Suspended`. New accounts default to `Teacher`. The legacy `User` enum case is not the default.
- Fortify enables registration, profile updates, and password changes. Email verification and public email-based password reset are disabled because mail delivery is unavailable. 2FA and passkeys are not enabled merely because supporting views or settings exist.
- Public registration and administrator-created accounts work immediately without verifying email. Existing null email verification timestamps do not block classroom access or saved-tool writes. Preserve historical/provider verification metadata; do not populate timestamps merely to bypass access checks. Externally provisioned temporary-password accounts still require their password change.
- Profile editing changes the name only. Submitting a different email is rejected; the existing email and verification timestamp are preserved. A request may omit the email or send the current one.
- Google is the configured social provider. OAuth handling is in `Http/Controllers/General/Auth` and `Actions/General/AuthenticateSocialUser`.
- Administrators create teachers with a confirmed password through `Admin/TeacherController`; no invitation is sent. Account editing supports an optional confirmed replacement password, invalidates existing sessions/remember tokens and password setup tokens, and sends no mail. Blank password fields preserve the existing password. The legacy invitation-send endpoint redirects to account editing; previously issued valid setup links still work without a verification email.
- `User::canUseTeacherWorkspace()` grants the Teacher and Admin roles access to the personal teaching workspace. `isTeacher()` remains an exact role check for account administration and legacy setup links. The `teacher` middleware and resource policies use the workspace capability; `admin` remains administrator-only. Active-account, password-change, ownership, and quota checks still apply. Email verification is not an authorization condition.
- Tool login/signup handoffs share `Site/ToolAuthRedirectController`. `config/site/tools.php` maps supported tool URL segments to named destinations. The destination comes from the route default, never a user-supplied redirect URL. Both successful login and registration consume the intended destination through General response classes.
- Password inputs use `components/general/password-field.blade.php` with `resources/js/common/password-visibility.js`, including student challenge entry and QR Wi-Fi passwords. Inputs start masked; each accessible eye button toggles only its own field without submitting the form. Native labels, validation attributes, and autocomplete remain intact; without JavaScript the input remains usable and the eye button stays hidden.

## Teacher workspace and classrooms

The teacher dashboard opens on `overview` for both teachers and administrators. It shows classroom/student counts, saved-resource counts across six types, the three most recently updated classrooms, and six recent works ordered across those resource types. Queries exclude other owners and soft-deleted records. An empty or unsupported section falls back to the overview. Administrators retain their Admin role and default login destination at `admin.dashboard`; explicit intended destinations such as classrooms take precedence. Navigation exposes both workspaces to administrators, and personal dashboard/resource pages consistently use the teacher layout.

Resource sections are `competitions`, `links`, `qr`, `certificates`, and `boards`, with search, sorting, and twelve items per page. Typing challenges use their own `teacher.typing.*` pages. `config/teacher/dashboard.php` owns these presentation sizes. Query assembly belongs to `Services/Teacher/DashboardService`.

Saved resources open through tool query parameters: `competition`, `qr`, `certificate`, `board`, and `short_link`. Access remains owner-authorized. The home page redirects a `competition` query to the wheel.

- A teacher owns classrooms and students. `classroom_student` is a many-to-many association that also carries `teacher_id`; a student may belong to multiple classrooms owned by the same teacher.
- Removing a classroom association does not delete the student. Restoring and attaching records must respect ownership and classroom limits.
- Classroom and student tables expose edit and delete/remove actions directly, without an overflow menu. Classroom deletion and student removal retain confirmation prompts; student removal only detaches the classroom association.
- `StudentImportService` imports the first column of CSV or the first XLSX sheet, recognizes the optional name header, checks UTF-8 and name length, and rejects spreadsheet formulas. It creates students and associations transactionally; names are not used to merge existing students.
- Imports accept CSV/XLSX up to 2048 KiB and cannot exceed 60 active students per classroom, including existing students. Manual additions, attachments, and student restoration enforce the same capacity for teachers and administrators. At capacity, classroom pages explain the limit and disable manual-add/import controls; removing a student makes room again. Classroom detail pages paginate students in groups of 30.
- `ClassroomRosterService` authorizes access and orders names by name then ID. The existing roster endpoint is `teacher.classrooms.roster`.
- The shared workspace drawer uses `components.site.teacher-workspace-drawer` and `resources/js/common/teacher-workspace.js`. Preserve `workspace:classroom-selected` and `workspace:works-opened` events when changing either side.

## Resource behavior and storage

### Wheel and competitions

`Services/Teacher/CompetitionService` creates a competition from one owned classroom or one direct list of 1-2000 names. It takes an independent snapshot, not a live synchronization with students. `competitions`, `competition_participants`, and `competition_results` are normalized tables; result name snapshots preserve history.

Updates use optimistic `version` checks inside transactions, returning conflicts through the controller. `Services/General/WheelNameNormalizer` and the wheel JavaScript modules normalize whitespace and case-insensitive duplicate names. Invalid non-string input remains invalid for validation.

Saved name lists are retired. Their old routes return 404; do not restore their models or JSON fields accidentally. The historical removal migration is intentionally irreversible. The local wheel draft key remains `nard-wheel-draft-v1` for compatibility.

### QR codes and short links

QR resources support static/dynamic modes and URL/text/Wi-Fi content. Shared payload building, resolution, SVG rendering, and QR eye geometry live in `Services/General`; saved QR operations belong to `Services/Teacher/QrCodeService`.

Saved QR quotas are independent per owner and mode: five static codes and ten dynamic codes, for both teachers and administrators using their personal workspace. Inactive and expired dynamic codes still count; soft-deleted codes do not. Creation checks the selected mode inside the existing user-row transaction lock, while updates remain allowed at capacity and cannot change a saved code's mode. The editor receives `limits.savedDynamicQrCodes` and `usage.savedDynamicQrCodes` alongside the existing total `usage.savedQrCodes`; `limits.savedQrCodes` applies to static saves. Static preview and download remain independent of saved-code quotas.

`POST /tools/qr/render` provides public previews. Dynamic scans use `/q/{public_code}` with status, expiry, and scan statistics. A previously selected template remains recoverable even if inactive or soft-deleted. The QR browser draft key is `muallem-qr-draft-v1`.

`Services/Teacher/ShortLinkService` owns destinations, slugs, expiry, status, QR design, and version conflicts. `/short/{slug}` is the public redirect; `/dashboard/links/{shortLink}` is the owner's detail page. Creation, updates, and QR operations require an active teacher/administrator account and ownership where applicable. Daily stats and total/unique visits are separate from global operational metrics.

### Certificates

`Services/Teacher/CertificateService` manages saved designs, templates, backgrounds, and versions. A historical template remains loadable after deactivation/soft deletion. Custom backgrounds are private files served through the authorized controller.

The browser supports individual or classroom batch certificates. `{{student_name}}` remains a template variable in the saved design and is replaced for preview/export. `design.student_name` stores the individual name. Classroom imports copy names without changing the classroom or deduplicating different students with the same name.

Exports render PNG or one A4 raster PDF page per student, collecting batches into ZIP. Names and selections remain local to the browser. Limits are 2000 names, 150 characters per name, 200 exports per batch, and 250 MiB per archive. These differ from the account's saved-design quota.

Drafts are scoped by account and document using `muallem-certificate-draft-v1:{draftScope}:{id|new}`, with legacy/guest recovery. Keep export processing sequential and cancellable. Arabic shaping and locally supplied fonts must survive export.

### Smart board

`resources/js/smart-board` separates state, rendering, viewport, classroom imports, and local storage. `Rules/Teacher/ValidSmartBoardState` validates saved state; `calendar` is a valid widget. `Services/Teacher/SmartBoardService` saves boards; assets remain private.

Public polls are separate from saved boards. `Services/Site/SmartBoardSessionService` manages six-character public codes, two-hour sessions, and authorization by the owner or `X-Smart-Board-Token`. Guests can create sessions. Joining uses `/board/join/{public_code}`. A participant's response updates their existing choice; it does not create duplicate votes. Results refresh explicitly; no WebSocket implementation should be assumed.

### Typing trainer and challenges

- Active ordered `TypingLesson`/`TypingLessonPassage` records supply Arabic/English practice. Individual progress is local.
- Teachers publish a challenge for one classroom and one language. Its ordered passages are snapshotted; all classroom students are included.
- Students choose a name, optionally enter a six-character password, and start immediately. Participant numbers distinguish duplicate names. Students do not need permanent accounts, approval queues, or synchronized starts.
- Optional start/end times are normalized to UTC through `UtcDateTime`. The server rejects early starts and late saves. Teachers can close challenges manually.
- Students complete passages in order. Starting again reuses the active passage; completing again does not duplicate the result. Only completed work is saved on the server; unfinished text is recovered locally.
- There is no periodic network polling in the student or teacher pages. Network requests occur on entry, starting the next passage, completing a passage, or explicit teacher refresh.
- Submitted characters (up to 100000) are evaluated on the server. Wrong characters do not advance the expected position, and deleting them does not erase recorded accuracy errors. Elapsed time runs from the server-side start to completion; time between passages is excluded.
- Rankings use cumulative passage duration, then accuracy; ties share a rank. Participant sessions are replaced on re-entry from another session. Password rotation invalidates the previous password and session.
- Password exports use real XLSX files with explicit text cells to prevent formula evaluation and preserve leading zeroes. Cards and password exports use `no-store`.
- Current tables are `typing_challenges`, `typing_participants`, and `typing_attempts`. Historical course migrations preserve existing results and remove the old approval workflow. Their destructive rollback cannot recreate removed approval data.
- `typing:expire` runs every minute for challenges with a past end time; open-ended challenges remain open. Participation requests also enforce the deadline.

### Screen recorder/editor

The recorder is a browser-only tool. There is no Eloquent recording project model or recording upload endpoint. Its modules separate capture, state/history, rendering, export, and storage. IndexedDB stores metadata and OPFS stores files; Mediabunny assists media inspection/conversion.

Browser permissions and codec support determine available capture/export modes. Recording locks editing, releases devices on success/failure, and preserves successful tracks when another track fails. Saves are serialized to avoid interleaved project versions. Imported audio participates in preview/export, subject to mute/volume settings. WebM export runs in real time, with optional MP4 conversion when supported; cancellation must release resources. Do not claim account synchronization or universal mobile screen-capture support.

## Persistence and limits

Database resources, private uploaded files, and local browser drafts are three different storage systems. Do not treat a browser draft as an account backup.

| Resource | Current limit | Configuration/owner |
| --- | --- | --- |
| Students per classroom | 60 | `teacher.resource_limits.students_per_classroom` |
| Saved static QR codes | 5 | `teacher.resource_limits.qr_codes` |
| Saved dynamic QR codes | 10 | `teacher.resource_limits.dynamic_qr_codes` |
| Short links | 100 | `teacher.resource_limits.short_links` |
| Saved certificates | 5 | `teacher.resource_limits.certificates` |
| Saved smart boards | 20 | `teacher.resource_limits.smart_boards` |
| Widgets / board state / board assets | 40 / 524288 bytes / 10 | `teacher.resource_limits.smart_board_*` |
| Competitions / competition participants | 100 / 2000 | `CompetitionService` and related validation |

Request budgets are independent of these quotas and live in `general.rate_limits.*`. Preserve their caller/session/IP separation and distinct time-window cache keys.

`config/filesystems.php` defines private local storage at `storage/app/private` and public media at `storage/app/public`. QR logos use `qr-logos`, certificate backgrounds use `certificate-backgrounds`, and board assets use `smart-boards/{id}` on the private disk.

A previous database inspection found a `typing_passages` table without a matching current model/migration. The supported code uses `typing_lessons` and `typing_lesson_passages`. Its origin is unresolved; do not delete an unrecognized live table as part of code cleanup.

## Administration, SEO, metrics, and integrations

Admin pages cover users/teachers, password management, advertisements, QR/certificate templates, typing curriculum, API clients, operational analytics, FAQs, the privacy policy, footer links, SEO, and audit history. `Services/Admin/AdminAuditService` records actions and before/after context.

FAQs live in `faqs`. The schema and data migrations import all 14 original questions; the public-copy migration removes shadda and updates the platform-section label. Admin CRUD validates question/answer lengths, display order, and visibility and records changes through `AdminAuditService`. The standalone `/faqs` page reads active rows ordered by `sort_order`, then ID, without a content cache; answers are escaped plain text with preserved line breaks. Deleting a question is permanent, and an empty table shows an empty state without repopulating defaults. The optional `FaqSeeder` only initializes an empty table when explicitly run.

The footer links to the public privacy policy. Its Markdown source and dedicated publication date live in `site_settings.privacy_policy` and `privacy_policy_updated_at`. The admin editor supplies formatting buttons, preserves ordinary textarea submission without JavaScript, and previews through an authorized endpoint without persisting drafts. `Services/General/MarkdownRenderer` disables raw HTML and unsafe links for both public display and preview. Policy updates are audited, leave footer links intact, and are visible on the next public request. `PrivacyPolicySeeder` is registered in `DatabaseSeeder` and initializes only a missing or empty policy; run it explicitly after the migration on existing installations.

The admin overview counts live accounts, classrooms, students, and resource types, with five recent accounts. It does not query daily site visits. Local `site_visits` collection was retired; the historical column remains. The analytics page reports operational tool events. Google Analytics configuration and per-resource ad/QR/link statistics are separate concerns.

`Services/Site/AdCampaignSelector` filters active campaigns by placement/time and then selects by weight. `Services/General/MetricService` and `VisitorIdentity` track operational events and deduplicate unique events. Footer settings use `Services/Site/SiteSettingsManager` and the `View/Composers/Site/FooterComposer`; updates must invalidate the appropriate cache.

`Enums/Site/SeoPage` defines the nine indexable public pages, including the privacy policy. `Services/Site/SeoManager` caches settings for 300 seconds. Indexing is allowed only in production, subject to each page's setting. Other environments, account/admin/teacher/participation pages, JSON, errors, and saved-resource query URLs send `noindex,nofollow`.

`robots.txt` is a controller response, not a static public file. Sitemap is unavailable outside production. Canonical/sitemap URLs use the configured `APP_URL` and named routes rather than request hosts/query strings. Do not invent `lastmod` dates or reintroduce a static robots file that bypasses Laravel. Static assets served directly by the web server require their own environment policy.

The external API is `POST /api/v1/users`, protected by Sanctum, trusted-client middleware, abilities, IP restrictions, and dedicated rate limits. `Actions/General/ProvisionApiUser` makes client/external-ID provisioning idempotent. New accounts receive a temporary password once and must change it. Never log tokens/passwords. General API responses use `success/message/data/errors/code/request_id`; web JSON endpoints do not all use this envelope.

## Frontend contracts

`general/layouts/app.blade.php` supplies RTL, SEO, Vite, and the shared site shell. `immersive=true` hides the general header/footer; `fullWidth=true` expands the tool workspace. All seven tools currently use immersive layouts. Admin and teacher layouts keep their respective navigation around shared elements. Their desktop sidebars and mobile menus list page links directly, without category headings.

`components/site` contains the shared header/footer, tool branding, tool header, advertisements, workspace drawer, certificate recipients/dialogs, and typing hand guide. Teacher names/navigation are in `components/teacher`; generic panel navigation and social authentication are in `components/general`. Classroom detail pages no longer show the typing-challenge creation shortcut; challenge management remains available from the teacher navigation.

The public header links to Home, Tools, About, and FAQs in that order on desktop and mobile. About (`/about`) and FAQs (`/faqs`) are separate public pages with SEO defaults. The compact dark-navy footer links to About, FAQs, and the privacy policy, and retains `id="footer"` and the current year. Footer icons are rendered from the active saved footer links, in their configured order. Administrators control each icon through Site Settings; saving visibility changes clears the footer cache, and disabling every link hides the icon group without removing the saved links.

The homepage uses `components/site/tool-card` for eight directory entries, with decorative previews in `tool-card-preview` and inline SVG icons in `tool-card-icon`. `صفوفي` is the first entry for guests and signed-in visitors and links to `teacher.classrooms.index`. The existing authentication middleware saves that intended destination for guests, so successful login returns them to their classrooms; signed-in teachers and administrators open their personal workspace directly. Existing account and ownership checks still apply. The wheel, QR, and certificate previews reuse existing public artwork; the other previews are static HTML/SVG. Cards use local RB fonts as a fallback and keep their accessible titles, named destinations, and stable card hooks. The visible tool-directory heading and introductory sentence remain above all eight cards. The search, category filters, and tool count have been removed. Preview content is hidden from assistive technology and has no independent controls; hover motion respects reduced-motion preferences.

The educational platforms appear in RTL order as Enjazzy, Mahak, and Computer Teacher, under `منصات تعليمية`. Arabic interface copy and seed data omit shadda while preserving other diacritics. The public-copy migration removes shadda from existing FAQ, privacy-policy, and SEO text, updates the old platform-section label in FAQs, and leaves account data, saved teacher resources, and footer-link settings intact.

Tool configurations expose policy-based `canSave` to their JavaScript clients. The legacy `verified` flag remains informational; it must not gate saving. Legacy verification URLs in tool configuration are null.

`resources/js/app.js` loads modules conditionally from DOM IDs/data attributes. Preserve these hooks when moving views. CSS remains in `resources/css`; JavaScript remains organized by tool. Local RB fonts and SVG icons are used in workspaces; shared templates also include existing external font/icon/analytics assets. Edit sources, then rebuild with Vite; `public/build` contains generated assets.

## Verification and operations

See README for normal commands. `phpunit.xml` isolates tests with SQLite `:memory:`, array stores, and sync queues; Feature tests use `LazilyRefreshDatabase`. Never use the live application database for tests.

| Area | Start with Feature tests |
| --- | --- |
| Architecture/configuration | `ApplicationStructureTest`, `RateLimitingTest`, `ToolAuthenticationRedirectTest` |
| Home/shared layouts/tools | `HomePageTest`, `PublicSiteContentTest`, `AdminFaqTest`, `PrivacyPolicyTest`, `ToolPageHeaderTest`, relevant `*ToolExperienceTest` |
| Teacher workspace/wheel | `DashboardTest`, `CompetitionTest`, `UserResourceDetailsTest`, `WheelDataNormalizationTest`, `RetiredNameListsTest` |
| Administrator teaching access | `AdminTeacherWorkspaceTest`, `DashboardTest` |
| Classrooms/imports | `TeacherManagementTest`, `TeacherImportTest`, `PhaseOneWorkspaceTest` |
| Accounts | `EmailIndependentAccountsTest`, `AuthenticationTest`, `SocialAuthenticationTest`, `TeacherInvitationTest`, `WheelAuthenticationTest`, `SmartBoardAuthenticationTest` |
| Saved tools | `QrCodeTest`, `CertificateTest`, `ShortLinkTest`, `SmartBoardTest`, `SmartBoardSessionTest` |
| Typing | `TypingChallengeTest`, `TypingCourseMigrationTest`, `AdminTypingLessonTest` |
| Admin/API/SEO | `Admin*Test`, `AdvertisingSeoTest`, `TrustedUserApiTest`, `SearchEngineIndexingTest` |

`npm run test:js` executes pure JavaScript state/normalization tests. Browser tests are optional separate Node test files using an available Playwright installation. Set `PLAYWRIGHT_MODULE_PATH` if the package is outside `node_modules`; `BROWSER_EXECUTABLE_PATH` can select Chromium (Edge is the default in these checks).

Build Vite before generating HTML browser fixtures from Feature tests:

| Browser script in `tests/js` | Fixture-producing Feature test | Environment switches |
| --- | --- | --- |
| `wheel-browser.test.js` | `HomeWheelExperienceTest` | `WHEEL_BROWSER_FIXTURES=1`, then `WHEEL_TEST_TEACHERS=1` |
| `smart-board-browser.test.js` | `SmartBoardToolExperienceTest` | `BOARD_BROWSER_FIXTURES=1`, then `BOARD_TEST_TEACHERS=1` |
| `qr-browser.test.js` | `QrToolExperienceTest` | `QR_BROWSER_FIXTURES=1` |
| `certificate-browser.test.js` | `CertificateToolExperienceTest` | `CERTIFICATE_BROWSER_FIXTURES=1` |
| `short-link-browser.test.js` | `ShortUrlToolExperienceTest` | `SHORT_LINK_BROWSER_FIXTURES=1` |
| `admin-panel-browser.test.js` | `AdminTest` | `ADMIN_BROWSER_FIXTURES=1` |
| `email-independent-accounts-browser.test.js` | `EmailIndependentAccountsTest`, `AdminTest`, `ShortUrlToolExperienceTest` | `EMAIL_INDEPENDENT_BROWSER_FIXTURES=1`, `ADMIN_BROWSER_FIXTURES=1`, `SHORT_LINK_BROWSER_FIXTURES=1` |
| `public-site-browser.test.js` | `PublicSiteContentTest` | `PUBLIC_SITE_BROWSER_FIXTURES=1` |
| `password-visibility-browser.test.js` | `PasswordVisibilityTest` | `PASSWORD_VISIBILITY_BROWSER_FIXTURES=1` |

Run scripts with `node --test tests/js/<script>`. Typing and teacher-panel browser scripts start isolated PHP servers/SQLite fixtures themselves. Recorder browser tests use synthetic capture tracks instead of user devices. Outputs belong under `storage/framework/testing`. HTML-fixture browser tests may mock API responses; Feature tests exercise the real server behavior. Do not describe historical browser checks as tests run for a new change.

Scheduled work in `routes/console.php`: typing expiry every minute; unique-event cleanup at 00:15; expired Sanctum token pruning at 00:30; smart-board sessions expired for more than a day at 00:45. Tasks use overlap protection and single-server coordination. Scheduling definitions do not prove that a production scheduler is running.

### Reorganization verification

Before the reorganization, the full PHP suite passed **400 tests with 3276 assertions**, with **one skipped test**. Final checks for this refactor:

- Full Pest suite: **445 passed, 3453 assertions, one skipped**. The skipped test generates short-link browser fixtures only when explicitly requested; it was also skipped in the baseline.
- Pure JavaScript suite: **80 passed**. Vite production build and Pint completed successfully. Vite reported an optional Fontaine font-fallback warning; no dependency was added.
- Isolated configuration, route, and Blade view caches built successfully. **45 focused tests with 311 assertions** passed with the isolated caches configured.
- The route inventory retained the same 175 compared route contracts (methods, URLs, names, and middleware), allowing the intended controller namespace changes and consolidated tool-auth controller.
- All **214 application classes/traits/enums** resolved through Composer autoloading. Local documentation links resolved, and no Arabic PHP or frontend source comments remained.

No live application migrations, dependency changes, or account creation were performed. Browser interaction/visual suites were not rerun for this structural refactor; the Feature suite renders the affected pages, and the Vite build validates the frontend bundle. Existing private-media access, Arabic interface strings, and resource limits were preserved.

## Maintaining this reference

Update only the sections affected by a change and the review date when rechecked. Keep current behavioral constraints, entry points, and reproducible verification commands. Avoid accumulating chronological UI task logs, machine-specific credentials, or unverified claims. Source code and current tests take precedence when this document becomes stale.
