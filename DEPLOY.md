# 🚀 Deploy PeerApirEval (required: “a deployed application accessible to the instructor”)

The guideline asks for a **working URL**. This project ships a `Dockerfile` and a `render.yaml`, so the free combination below works with a Laravel app:

* **Neon** (free Postgres database) — <https://neon.tech>
* **Render** (free web hosting from Docker) — <https://render.com>
* **GitHub** (your repo)

> Tell your instructor you are using Laravel + Docker hosting — the guideline says tools must be “instructor-approved”.
> Free hosting sleeps when unused: **open the URL 1–2 minutes before your presentation** so it wakes up.

## 1. Put the project on GitHub
Upload the **whole project folder** (the one with `artisan` and `Dockerfile`). Do not upload `.env` (it is ignored automatically).

> If you used *Option B* (merged into your old `backend` folder), also copy `Dockerfile`, `.dockerignore`, `docker\start.sh`, `render.yaml`, `bootstrap\app.php` and `app\Providers\AppServiceProvider.php` from the zip into your project, because hosting needs them.

## 2. Create the database on Neon
1. Sign up → **Create project** (any name, region near Singapore).
2. Copy the **connection string** (looks like `postgresql://user:password@ep-xxxx.aws.neon.tech/neondb?sslmode=require`).

## 3. Generate the app key (on your PC)
```powershell
php artisan key:generate --show
```
Copy the whole output, e.g. `base64:b1tgpMehkZWx372wzZzNaN38a6xHjOCz45VF8XXO0qs=`.

## 4. Create the web service on Render
1. Render → **New → Blueprint** → connect your GitHub repo (it reads `render.yaml`).
2. Fill in the three secret values it asks for:
   * `APP_KEY` = the key from step 3
   * `APP_URL` = `https://<your-service-name>.onrender.com`
   * `DB_URL` = the Neon connection string
3. **Apply.** The first build takes several minutes. When it says *Live*, open the URL.

On start-up the app runs `php artisan migrate --force` and (because `SEED_DEMO=true`) adds the demo accounts if the database is empty.

## 5. Optional: turn on the real AI
In Render → your service → **Environment**: set `PEERAPIREVAL_AI_DRIVER=gemini` and `GEMINI_API_KEY=…` (or `anthropic` + `ANTHROPIC_API_KEY`). Without a key the built-in offline assistant is used automatically.

## 6. Before the defense
* Open the URL once to wake the server; sign in as adviser and as a student.
* Put the URL and sample credentials in your paper and slides.
* After real students register, set `SEED_DEMO=false` if you don’t want the sample users to be re-added to an empty database.
