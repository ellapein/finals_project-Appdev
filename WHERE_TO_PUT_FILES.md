# 📍 Where to put the files — AppDev (Laravel)

You already have a Laravel project at
`C:\Users\riche\Documents\3rd year na siya\appdev-project\backend`
so the **easiest path is Option B: copy our files into that folder.** (Option A is a clean new project.)

> ⚠️ Your earlier error `No connection could be made… 127.0.0.1:3306` means **MySQL was not running.**
> Open **XAMPP Control Panel → Start MySQL** (and Apache) before any `php artisan migrate`.

---

## Step 0 — Check what you have (PowerShell in VS Code)

```powershell
cd "C:\Users\riche\Documents\3rd year na siya\appdev-project\backend"
php -v                 # PHP 8.2+ works for Option B.  Option A (clean copy) needs PHP 8.3+
php artisan --version  # Laravel 11, 12 or 13 are all fine
```

## Step 1 — Create the database (phpMyAdmin)

`http://localhost/phpmyadmin` → **New** → name: **`peercheck`** → collation **`utf8mb4_unicode_ci`** → Create.

---

# OPTION B (recommended) — copy into your existing `backend` folder

Unzip `appdev-finals.zip` somewhere temporary (e.g. Desktop). In the unzipped folder you will see the same layout as Laravel (`app`, `config`, `database`, `public`, `resources`, `routes`, `tests`). Copy these into your `backend` folder, **choosing “Replace the files in the destination”** when Windows asks:

| # | Copy from the zip | Paste into `backend\` | Replace? |
|---|---|---|---|
| 1 | `app\Http\Controllers\` (all files + `Adviser` folder) | `app\Http\Controllers\` | yes |
| 2 | `app\Http\Middleware\EnsureRole.php` | `app\Http\Middleware\` | new |
| 3 | `app\Models\User.php`, `Team.php`, `Evaluation.php` | `app\Models\` | **replaces your User.php** |
| 4 | `app\Services\` (FeedbackAssistant.php, LlmClient.php) | `app\Services\` | new folder |
| 5 | `app\Support\Peer.php` | `app\Support\` | new folder |
| 6 | `config\peercheck.php` | `config\` | new |
| 7 | `database\factories\TeamFactory.php`, `UserFactory.php` | `database\factories\` | replace |
| 8 | `database\migrations\2026_01_01_000001_create_teams_table.php`<br>`…000002_create_users_table.php`<br>`…000003_create_evaluations_table.php` | `database\migrations\` | new |
| 9 | `database\seeders\DatabaseSeeder.php` | `database\seeders\` | replace |
| 10 | `public\css\styles.css` and `public\js\app.js` | `public\css\` and `public\js\` | new folders |
| 11 | `resources\views\` → folders `adviser`, `auth`, `components`, `layouts`, `student` + file `guide.blade.php` | `resources\views\` | new |
| 12 | `routes\web.php` | `routes\` | **replaces yours** |
| 13 | `tests\Concerns\`, `tests\Feature\*Test.php` | `tests\` | new |

### Then DELETE these (they clash with ours)

| Delete this file in `backend\` | Why |
|---|---|
| `database\migrations\0001_01_01_000000_create_users_table.php` | our users/teams/sessions migrations replace it |
| `tests\Feature\ExampleTest.php` and `tests\Unit\ExampleTest.php` | the sample tests expect the old home page |
| `resources\views\welcome.blade.php` | not used any more (optional) |

> Do **not** copy `bootstrap\app.php`, `composer.json`, `phpunit.xml` or `app\Providers\AppServiceProvider.php` — keep yours. (Ours only differ for cloud deployment.)

### Edit `backend\.env` (open the file, change/add these lines)

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=peercheck
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database

PEERCHECK_ADVISER_CODE=SORSU-ADVISER
PEERCHECK_AI_DRIVER=local
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.0-flash
ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-haiku-4-5
```
(Your old file said `DB_DATABASE=laravel` — change it to `peercheck`.)

### Run

```powershell
php artisan config:clear
php artisan migrate:fresh --seed     # ⚠️ erases every table in the "peercheck" database, then adds demo data
php artisan serve                    # open http://127.0.0.1:8000
php artisan test                     # optional: runs the written tests — please record the result in your paper
```

Sign in with `adviser@sorsu.edu.ph / adviser123` or `juan@student.sorsu.edu.ph / student123` (also `ana`, `mark`, `liza` @student.sorsu.edu.ph, password `student123`).
Team codes: `CAP-ALPHA`, `CAP-BRAVO` · Adviser sign-up code: `SORSU-ADVISER`.

---

# OPTION A — clean new project from the zip

Needs **PHP 8.3+** and **Composer**.

```powershell
# 1. unzip to e.g.  C:\Users\riche\Documents\3rd year na siya\appdev-project\peercheck
cd "C:\Users\riche\Documents\3rd year na siya\appdev-project\peercheck"
composer install
copy .env.example .env          # DB settings are already for XAMPP MySQL, database "peercheck"
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

---

## What every file does (so you can explain it in the defense)

```
routes/web.php                      all URLs; student routes vs adviser routes (role guard)
app/Http/Middleware/EnsureRole.php  sends the wrong role back to their own home page
app/Http/Controllers/
   AuthController                   register / sign in / sign out
   DashboardController              student dashboard + progress
   EvaluationController             create / update / list / delete MY evaluations
   TeamController                   student team page + profile
   AssistantController              ✨ emerging tech: AI comment coach (students)
   Adviser/ResultsController        results, averages, CSV export
   Adviser/InsightController        ✨ emerging tech: AI summary (advisers)
   Adviser/TeamController           create / edit / delete teams, remove members
app/Models/                         User, Team, Evaluation  (Evaluation::writtenBy = the privacy rule)
app/Services/FeedbackAssistant.php  ✨ AI logic (offline NLP + optional Gemini/Claude)
app/Services/LlmClient.php          ✨ calls Gemini / Claude, falls back safely
app/Support/Peer.php                criteria, rating scale, roles (change wording here)
config/peercheck.php                adviser code, team size, AI settings
database/migrations/                tables: teams, users (+sessions), evaluations
database/seeders/DatabaseSeeder.php demo accounts and sample evaluations
resources/views/                    Blade pages (layouts, auth, student, adviser)
public/css/styles.css, js/app.js    design + small scripts (AI buttons, live average)
tests/Feature/                      Auth, Evaluation, Privacy, TeamManagement, Assistant tests
Dockerfile, docker/start.sh, render.yaml   for deployment (see DEPLOY.md)
```

## Turn on the real AI (optional)

1. Get a free key at <https://aistudio.google.com/apikey>.
2. In `.env`: `PEERCHECK_AI_DRIVER=gemini` and `GEMINI_API_KEY=your-key`.
3. `php artisan config:clear`. If the key is missing or the internet fails, the app silently uses the built-in offline analysis — your demo never breaks.

## Quick fixes

| What you see | Fix |
|---|---|
| `SQLSTATE[HY000] [2002] … actively refused it` | MySQL isn’t running → XAMPP → Start MySQL |
| `Unknown database 'peercheck'` | Create it in phpMyAdmin (Step 1) |
| `Table 'users' already exists` | You forgot to delete `0001_01_01_000000_create_users_table.php`, or use `php artisan migrate:fresh --seed` |
| `Class "App\Services\FeedbackAssistant" not found` | Folder `app\Services` wasn’t copied → copy it, then `composer dump-autoload` |
| Page has no styling | `public\css\styles.css` not copied |
| `No application encryption key` | `php artisan key:generate` |
| Changes in `.env` ignored | `php artisan config:clear` |

---

# 🎓 NEW: Grading-system connection (improvement feature)

Peer evaluation now feeds the school grade: **Final % = Group grade × (100 − W)% + Peer % × W% + adviser adjustment**, converted to a 1.00–5.00 grade. Advisers enter group grades, set W, then **release**; students see only their own final grade (never peer scores). The school/registrar gets the result by **CSV export** or the **token-protected API**.

## Files to copy (same rule: copy into the same folder name in `backend\`)

| Copy from the zip | Paste into `backend\` | Notes |
|---|---|---|
| `config\grading.php` | `config\` | **edit the grade scale to match your school** |
| `app\Support\Grading.php` | `app\Support\` | the grading maths |
| `app\Services\GradeCalculator.php` | `app\Services\` | |
| `app\Models\GradeSetting.php`, `GradeEntry.php` | `app\Models\` | |
| `app\Http\Middleware\VerifyGradesToken.php` | `app\Http\Middleware\` | API token check |
| `app\Http\Controllers\GradeController.php` | `app\Http\Controllers\` | student "My Grade" |
| `app\Http\Controllers\Adviser\GradeController.php` | `app\Http\Controllers\Adviser\` | |
| `app\Http\Controllers\Api\GradeApiController.php` | `app\Http\Controllers\Api\` | new folder |
| `database\migrations\2026_01_01_000004_create_grade_tables.php` | `database\migrations\` | |
| `database\seeders\GradeDemoSeeder.php` | `database\seeders\` | optional demo grades |
| `resources\views\adviser\grades.blade.php` | `resources\views\adviser\` | |
| `resources\views\student\grade.blade.php` | `resources\views\student\` | |
| `routes\web.php` | `routes\` | **replace** (adds 5 grade routes + API) |
| `resources\views\layouts\app.blade.php` | `resources\views\layouts\` | **replace** (adds Grades / My Grade links) |
| `tests\Feature\GradeTest.php` | `tests\Feature\` | |

Add to `.env` (token only needed for the API; make one with `php -r "echo bin2hex(random_bytes(24));"`):
```
GRADES_API_TOKEN=paste-your-long-random-token
```

Run (keeps your existing data — do NOT use migrate:fresh):
```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed --class=GradeDemoSeeder   # optional: demo Midterm grades for CAP-ALPHA
php artisan test
```

How to use: sign in as adviser → **🎓 Grades** → pick team + period → type group grades → set peer weight → **Save** → tick **Release** + Save → **Export CSV**. Students open **🎓 My Grade**.

API for the school system: `GET /api/v1/grades?team=CAP-ALPHA&term=Final` with header `Authorization: Bearer <GRADES_API_TOKEN>` (returns only released final grades).

⚠ Tell your instructor this is a CSV/API integration; a direct link to the real school database needs their approval and the official grade scale.
