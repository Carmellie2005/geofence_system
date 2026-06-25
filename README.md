# Campus Security Patrol Monitoring System

A Laravel web application for campus security patrol monitoring. The system lets supervisors manage guards, checkpoints, patrol schedules, patrol logs, incidents, analytics, reports, and map-based geofence areas. Guards can view assigned patrol routes, verify checkpoints with selfie/face verification, GPS, QR scanning, and checklists, then submit incident reports with images.

## Technology Stack

- Backend: PHP 8.1+ and Laravel 10
- Database: MySQL
- Authentication: Laravel session auth with role middleware
- Optional OAuth: Laravel Socialite for Google sign-in
- Optional AI: OpenAI chat completions API for home assistant, analytics insights, and checkpoint icon classification
- Frontend: Blade templates with HTML, CSS, and JavaScript
- Browser libraries loaded by CDN: OpenLayers, Chart.js, `html5-qrcode`, `@vladmandic/face-api`, and `qrcodejs`
- Maps: OpenLayers using a Google satellite tile endpoint
- File storage: Laravel `public` disk for incident images, patrol selfies, and guard face enrollment images

## Main Roles

### Admin / Supervisor

The application stores this role as `admin`.

- Dashboard with guard, checkpoint, assignment, scan, incident, chart, and map summaries
- Guard account management
- Guard face enrollment image upload and removal
- Checkpoint CRUD with generated QR payloads
- Printable checkpoint QR pages
- Polygon geofence creation and editing on a map
- Checkpoint building type and map icon classification with OpenAI when configured, plus local heuristic fallback
- Evening patrol schedule management from `18:00` to `23:59`
- Legacy date-based patrol assignment management
- Patrol log filtering by status, guard, checkpoint, and date range
- Incident review with status, severity, supervisor notes, and resolution tracking
- Analytics charts and optional AI-generated supervisor insights
- Filtered and printable reports
- Settings summary page
- Database notifications for patrol, schedule, and incident events

### Guard

- Guard dashboard with today's assignments, scan counts, recent logs, recent incidents, and map data
- Schedule view by date
- Patrol scan flow:
  - browser GPS/location capture
  - pre-scan checklist
  - selfie capture
  - optional face match against supervisor-uploaded enrollment images
  - QR scanning through `html5-qrcode`
  - manual QR payload fallback
  - assignment/date validation
  - optional time-window validation
  - polygon or circle geofence validation
  - verified or rejected patrol log creation
- Post-scan checklist for verified patrol logs
- Patrol history with status filtering
- Incident report creation with category, severity, optional checkpoint/log link, occurrence date, and up to 4 images
- Own incident list and incident detail pages
- Database notifications for schedule and incident updates

## Important Behavior

- A checkpoint scan is only verified when the guard is assigned to the checkpoint for the current date and passes the configured validation checks.
- Geofence validation is active when the checkpoint has a valid polygon or circle geofence. If a checkpoint geofence is disabled, the scan can still pass other validations.
- Patrol schedules created through the schedule module are restricted to evening hours, `18:00` to `23:59`.
- Scan time restrictions are enabled by default outside tests. Set `PATROL_ENFORCE_TIME_RESTRICTIONS=false` for local demos that need scanning outside the scheduled time.
- Selfie verification is required before QR submission. In `local` environment, `SELFIE_DEMO_FALLBACK` defaults to enabled when a guard has no face enrollment images. Set `SELFIE_DEMO_FALLBACK=false` to require real face enrollment matching.
- Camera, geolocation, maps, charts, QR scanning, and face matching depend on browser permissions and CDN access. Camera and geolocation work best on `localhost` or HTTPS.

## Installation

1. Install PHP dependencies:

```bash
composer install
```

2. Create the environment file and application key:

```bash
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell, use:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

3. Configure the database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=geofence
DB_USERNAME=root
DB_PASSWORD=
```

4. Run migrations and seeders:

```bash
php artisan migrate --seed
```

For a clean local reset only, use:

```bash
php artisan migrate:fresh --seed
```

5. Create the public storage link:

```bash
php artisan storage:link
```

6. Start the Laravel development server:

```bash
php artisan serve
```

Open the app at the URL printed by Artisan, usually `http://127.0.0.1:8000`.

## Optional Frontend Commands

The repository includes Vite defaults in `package.json`, although most current page styling and scripts are written directly in Blade templates and loaded through CDNs.

```bash
npm install
npm run dev
```

For production asset builds:

```bash
npm run build
```

## Environment Options

```env
SEED_DEFAULT_CHECKPOINTS=true
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o-mini
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
SELFIE_DEMO_FALLBACK=true
PATROL_ENFORCE_TIME_RESTRICTIONS=true
```

- `SEED_DEFAULT_CHECKPOINTS=true` seeds default campus checkpoints with polygon geofences. The seeder always creates or repairs the default admin account and checklist items.
- `OPENAI_API_KEY` enables AI responses for the home assistant, analytics insights, and checkpoint icon classification. Without a key, the system uses local fallback behavior.
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` enable Google sign-in. Google registration creates guard accounts by default.
- `SELFIE_DEMO_FALLBACK` controls whether local/demo selfie capture can continue without enrolled face images.
- `PATROL_ENFORCE_TIME_RESTRICTIONS` controls whether scan validation enforces evening and schedule time windows.

After changing environment values, clear cached config if needed:

```bash
php artisan config:clear
php artisan cache:clear
```

## Default Account

The seeder creates one admin/supervisor account:

- Email: `admin@campuspatrol.local`
- Password: `password`

Guard demo accounts are not created by the current seeder. Create guard accounts through `/register`, Google sign-in, or the admin Guard Management page.

## Main Routes

Public and authentication:

- `/`
- `/home/chat`
- `/login`
- `/register`
- `/auth/google/redirect`
- `/auth/google/callback`

Shared authenticated routes:

- `/dashboard`
- `/logout`
- `/notifications/{notification}/read`
- `/notifications/read-all`

Admin / supervisor routes:

- `/admin/checkpoints`
- `/admin/checkpoints/{checkpoint}`
- `/admin/guards`
- `/admin/schedules`
- `/admin/assignments`
- `/admin/logs`
- `/admin/incidents`
- `/admin/analytics`
- `/admin/reports`
- `/admin/reports/print`
- `/admin/settings`

Guard routes:

- `/guard/schedules`
- `/guard/scan`
- `/guard/checklists/{patrolLog}/edit`
- `/guard/history`
- `/guard/incidents`
- `/guard/incidents/create`

API:

- `/api/user` protected by Sanctum authentication

## Seeded Data

The seeder creates:

- Admin/supervisor account
- Default checklist items
- Optional default checkpoints when `SEED_DEFAULT_CHECKPOINTS=true`

If default checkpoints are enabled and guard accounts already exist, the seeder can also create current and next-day patrol assignments and schedules for the first two guard accounts. On a fresh database, create guard accounts first if you need assigned patrol schedules for testing.

## Testing

Run the test suite with:

```bash
php artisan test
```

Current tests cover geofence calculations, guard patrol scan validation, and admin checkpoint persistence.

## Operational Notes

- Run `php artisan storage:link` before testing image uploads or viewing stored selfies/enrollment/incident images.
- Browser camera and location permissions are required for the scan page.
- QR codes are generated from checkpoint `code` values, using the checkpoint QR page.
- AI features are optional and fail over to local fallback text/classification when no OpenAI key is configured.
- Some frontend functionality depends on internet access to CDN libraries and map tiles.
