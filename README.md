# NutriCare — Clinical Nutritionist & Patient Platform

A web dashboard for clinical nutritionists and administrators, together with a versioned REST API for the Flutter patient app.

Patients log meals (including dishes picked from a restaurant's QR menu). Each plate is classified **green / yellow / red** against meal-level goals that the nutritionist sets. Weekly history feeds an explainable adherence index, anomaly alerts, goal recommendations and achievements.

| Layer | Technology |
| :--- | :--- |
| Backend | Laravel 13 (PHP 8.2+), MySQL 8+ |
| Web UI | Vue 3 (`<script setup>`), Inertia.js v3, Tailwind CSS v4, Chart.js |
| Mobile auth | Laravel Sanctum bearer tokens (patient role only) |
| Real-time | Laravel Reverb (Pusher protocol) for 1-to-1 chat and read receipts |
| Push | Firebase Cloud Messaging HTTP v1 (`app/Services/FcmNotificationService.php`) |
| API docs | `dedoc/scramble`, available at **`/docs/api`** (OpenAPI JSON at `/docs/api.json`) |

Further documentation is in [`docs/`](../docs) at the repository root:

- [SECURITY_AND_MIDDLEWARE.md](../docs/SECURITY_AND_MIDDLEWARE.md): RBAC, the middleware pipeline, IDOR prevention, rate limits and headers.
- [AI_AND_RULE_ENGINE.md](../docs/AI_AND_RULE_ENGINE.md): every formula, weight and threshold of the zone engine and `NutritionIntelligenceService`.
- [FLUTTER_API_INTEGRATION.md](../docs/FLUTTER_API_INTEGRATION.md): auth flows, uploads, FCM payloads and chat channels for the mobile team.

---

## 1. Requirements

- PHP 8.2 or later, with the `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` and `intl` extensions
- Composer 2
- Node 20 or later, with npm
- MySQL 8.0 or later (MariaDB 10.6+ also works)

## 2. Installation

```bash
cd nutricare
composer install
npm install

cp .env.example .env
php artisan key:generate
php artisan reverb:install         # or fill REVERB_APP_ID / KEY / SECRET in .env by hand

# create the database first: CREATE DATABASE nutricare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
php artisan migrate --seed
php artisan storage:link           # meal photos and avatars are served from /storage

npm run build                      # or `npm run dev` while developing
```

### Run everything locally

Run each of these in its own terminal:

```bash
php artisan serve                  # http://localhost:8000
php artisan queue:work             # e-mails, push notifications, chat broadcasts
php artisan reverb:start           # websockets on :8080
npm run dev                        # optional: Vite hot reload
```

The queue worker is required. Welcome e-mails, FCM pushes and chat broadcasts are queued jobs, so without a worker they wait in the `jobs` table.

## 3. Seeded accounts

`php artisan migrate --seed` (or `php artisan migrate:fresh --seed`) creates:

| Role | Email | Password | Notes |
| :--- | :--- | :--- | :--- |
| Admin | `admin@nutricare.test` | `password` | Signs in at `/login` and is sent to `/admin/dashboard` |
| Nutritionist | `doctor@nutricare.test` | `password` | Dr. Elif Yalçın, 16 patients |
| Nutritionist | `doctor2@nutricare.test` | `password` | Dr. Kerem Aksoy, 8 patients |
| Restaurant | `restaurant@nutricare.test` | `password` | Köşe Lokantası (İstanbul). Also `restaurant2@` (Ege Balık Evi) and `restaurant3@` (Sabah Kahvaltı Evi). Sign in at `/login` |
| Patient (mobile API) | `ayse.demir87@gmail.com` | `password` | 24 patients in total, each with a realistic Gmail address, e.g. `zeynepkaya.run@gmail.com`, `mehmetyildiz1978@gmail.com`. The full list is in `database/seeders/DatabaseSeeder.php` |

The patient Gmail addresses are made up but could belong to real people. Seeding never sends mail, but keep `MAIL_MAILER=log` while using demo data so that "Resend login details" does not e-mail a stranger.

The seeder also creates three restaurants with bilingual menus and two weeks of QR scans. To add them to an existing database without touching patients, run `php artisan db:seed --class=RestaurantSeeder`.

Each patient has 30 days of meals with Turkish dishes and QR-menu items, plus daily water, weight entries every 2–3 days, workouts, versioned goals, unlocked achievements, chat threads and notification history.

Patients follow different behaviour profiles, so every alert type appears on the dashboard:

- 48-hour logging gaps
- a weekend spike
- a chronic protein deficit
- a weight plateau
- calorie overshoot

## 4. Environment variables

| Variable | Purpose |
| :--- | :--- |
| `APP_URL` | Base URL; used for photo and avatar URLs and the links in e-mails |
| `APP_TIMEZONE` | Clinic time zone (default `Europe/Istanbul`). Defines "today", streaks and weekends |
| `DB_*` | MySQL connection |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP for welcome and onboarding e-mails. `log` writes them to `storage/logs/laravel.log` |
| `QUEUE_CONNECTION` | `database` (default) or `redis` |
| `BROADCAST_CONNECTION` | `reverb` |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | Reverb server and client settings (also exposed to Vite as `VITE_REVERB_*`) |
| `FCM_PROJECT_ID` | Firebase project id |
| `FCM_CREDENTIALS` | Path to the Firebase service-account JSON (default `storage/app/private/firebase-service-account.json`). Keep it out of git |
| `SANCTUM_TOKEN_EXPIRATION` | Mobile token lifetime in minutes (default 43200 = 30 days) |
| `MOBILE_APP_ANDROID_URL`, `MOBILE_APP_IOS_URL` | Store links in the patient welcome e-mail |

If FCM is not configured, notifications are still stored and shown in the patient's in-app inbox (`status = stored`). The admin health panel shows FCM as "Not configured".

## 5. Feature map

| Module | Where |
| :--- | :--- |
| Unified login; no `/register` | `routes/web.php`, `Auth/LoginController` |
| Forced password change on first login (web and API) | `EnsurePasswordIsChanged`, `Auth/PasswordController`, `POST /api/v1/auth/change-password` |
| Admin: nutritionist CRUD, suspend/activate, archive/restore (soft delete), resend credentials | `/admin/nutritionists`, `Admin/NutritionistController` |
| Admin: platform KPIs, meals per day, zone share, deferred system-health checks | `/admin/dashboard` |
| Nutritionist dashboard: average adherence, priority alerts, top performers, recent achievements, latest meals, patient grid | `/dashboard`, `DashboardController` |
| Patient registration with a queued welcome e-mail and starter goals (Mifflin-St Jeor) | `/patients` drawer, `AccountService::createPatient` |
| Patient workspace: insights, daily, weekly and **meal-level** goals, filterable meal history, achievements | `/patients/{id}` |
| Custom recognition badges | Achievements tab, `AchievementService::grantCustom` |
| 1-to-1 real-time chat with attachments, unread counters and read receipts | `/chat`, `ChatService`, `MessageSent` / `MessagesRead` events |
| Push notification dispatcher (one patient or broadcast), templates, delivery and open stats | `/notifications`, `PushNotificationService`, `SendPushNotification` job |
| Nutritionist profile: bio, focus areas, qualifications, consultation hours, avatar, password | `/profile` |
| Rule-based zone engine | `app/Services/ZoneEngine.php` |
| Adherence index, anomalies, goal recommendations | `app/Services/NutritionIntelligenceService.php` |
| Flutter API (`/api/v1/*`) | `app/Http/Controllers/Api/V1`, `routes/api.php` |
| Admin: restaurant listing, single login per restaurant, suspend/archive, subscription end date | `/admin/restaurants`, `Admin/RestaurantController` |
| Restaurant dashboard (TR/EN): categories and sub-categories, dishes with prices and a Codex / EU 1169/2011 / TGK nutrition declaration, allergens, QR codes, data declaration | `/restaurant/*`, `Restaurant/*` controllers, `MenuItemService` |
| Customer QR menu (TR/EN, `/m/{token}`): filters, nutrition labels, plate calculator; patients sign in with app credentials for personal zones and meal logging | `QrMenuController`, `QrMenuService`, `resources/js/Pages/QrMenu` |

## 6. API documentation

Open **`http://localhost:8000/docs/api`**. The OpenAPI spec is generated from routes, FormRequests and JsonResources, and the docs page includes a "Try it" console.

- **Access:** the docs are open in the `local` environment. In other environments only signed-in admins and nutritionists can view them; see the `viewApiDocs` gate in `AppServiceProvider`.
- **Static export:** `php artisan scramble:export` writes `api.json`.

## 7. Tests

```bash
php artisan test
```

There are 76 tests. They run on in-memory SQLite and cover:

- **Zone engine:** every band, the protein rule and food exclusions.
- **Intelligence service:** scoring, anomaly detection, the OLS weight trend and recommendation safety.
- **Security:**
  - there is no public registration
  - role routing and role isolation
  - IDOR on patients, chats and meals
  - suspended accounts
  - password rotation on web and API
  - Sanctum token scopes
  - security headers

## 8. Production checklist

- Set `APP_ENV=production` and `APP_DEBUG=false`. HTTPS is then forced and HSTS is sent.
- Run `php artisan config:cache route:cache view:cache` and `npm run build`.
- Run `queue:work` and `reverb:start` under Supervisor or systemd.
- Serve Reverb behind TLS (`REVERB_SCHEME=https`) and update `VITE_REVERB_*` before building.
- Put the Firebase key outside the web root and make it readable only by the PHP user.
- Schedule database backups. Meal photos live in `storage/app/public`; chat attachments live in `storage/app/private` and are served only through signed URLs that expire after 30 minutes.

## 9. Project structure

```text
app/
  Events/                MessageSent, MessagesRead (broadcast)
  Http/Controllers/      Web (Inertia) controllers + Admin/ + Auth/ + Api/V1/
  Http/Middleware/       EnsureUserHasRole, EnsureAccountIsActive, EnsurePatientOwnership,
                         EnsurePasswordIsChanged, SecurityHeadersMiddleware, HandleInertiaRequests
  Http/Requests/         FormRequests (Admin/, Nutritionist/, Api/, Auth/)
  Http/Resources/        JsonResources for the mobile API
  Jobs/                  SendPushNotification
  Mail/                  PatientWelcomeMail, NutritionistOnboardingMail (queued + encrypted)
  Models/                User, profiles, PatientGoal, MealLog, WaterLog, WeightEntry, ActivityLog,
                         Achievement, Conversation, Message, PushNotification, DeviceToken
  Services/              ZoneEngine, NutritionIntelligenceService, AchievementService, AccountService,
                         MealLogService, ChatService, PushNotificationService, FcmNotificationService
database/migrations/     normalised schema with FKs, composite indexes, soft deletes
database/seeders/        DatabaseSeeder (realistic 30-day clinic)
resources/js/            Layouts/, Components/, Pages/ (Vue 3 + Inertia)
../docs/                security, algorithm, QR menu and Flutter integration guides
tests/                   Unit + Feature tests
```
