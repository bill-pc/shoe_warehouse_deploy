# Demo: Vercel + Neon + Render

Run PowerShell in `C:\xampp\htdocs\Shoe_Warehouse_deploy`. Confirm `git branch --show-current` is `deploy/vercel-setup`, and `git remote -v` is `bill-pc/shoe_warehouse_deploy`. These instructions perform deployment only when you execute them; the source preparation does not deploy.

## 1. Neon and schema

Create a separate Neon project/database for this demo. Enable pgvector by running `csdl/schema.sql` (it includes CREATE EXTENSION vector). Use the direct hostname, **without `-pooler`**: the application sets `audit.user_id` on the connection before queries, so transaction pooling is unsuitable. Keep audit triggers intact. Set `DB_SSLMODE=require`. Do not reuse production data.

Install PostgreSQL client tools and use the connection values from Neon. Enter passwords at the interactive prompt, never in a command or connection URL:

```powershell
$env:PGHOST = 'your-direct-host.neon.tech'
$env:PGDATABASE = 'your_demo_database'
$env:PGUSER = 'your_demo_role'
$env:PGSSLMODE = 'require'
psql -W -v ON_ERROR_STOP=1 -1 -f csdl/schema.sql
psql -W -v ON_ERROR_STOP=1 -1 -f csdl/hosting.sql
```

Use an empty database. The schema contains tables, 512-dimensional vectors, constraints, sequences and original audit/cleanup functions and triggers, but no backup rows or password hashes. `hosting.sql` adds durable image storage for this small demo. Base64 storage increases image size; this is not intended as a large production media store.

## 2. Environment and demo users

```powershell
Copy-Item .env.example .env
notepad .env
```

Fill `DB_*` from Neon. Quote passwords in the local INI-style `.env`. Configure `UPLOAD_STORAGE=postgres`. Configure `SESSION_REDIS_URL` with a TLS Redis connection supported by phpredis, including provider credentials; use a separate Redis database/prefix for the demo. Vercel instances share this session store. Empty Redis configuration uses local file sessions and is only suitable for local testing. Do not use a provider's REST URL as a Redis TCP URL.

Create demo users once, entering each password securely in PowerShell (minimum 12 characters). This command passes passwords over stdin, not command-line arguments; do not enable shell tracing or transcripts:

```powershell
$passwords = foreach ($role in 'ADMIN','MANAGER','STAFF') {
    $secure = Read-Host "Demo $role password" -AsSecureString
    [System.Net.NetworkCredential]::new('', $secure).Password
}
$passwords | php scripts/create-demo-users.php
Remove-Variable passwords,secure
```

Record the generated numeric login IDs. The script inserts users only; it does not overwrite existing accounts. Password hashes are created at runtime. Use PHP with pgsql enabled or execute this script in the Docker image with `--env-file .env`.

## 3. Docker local

```powershell
docker build -f Dockerfile.vercel -t shoe-warehouse-demo .
docker run --rm --name shoe-demo -p 127.0.0.1:8080:80 --env-file .env shoe-warehouse-demo
# In a second terminal:
Invoke-WebRequest http://localhost:8080/healthz
Start-Process http://localhost:8080/
```

`/healthz` checks the web server only, not Neon/Redis/AI. The web root is `public/`; Composer installs from the existing lockfile. `.env`, backup, local vendor and AI models are excluded from the build. Redis session cookies are Secure: use HTTPS when testing shared sessions, or leave Redis unset for local HTTP testing.

## 4. Vercel Preview

After reviewing the diff and separately authorizing commit/push, import **bill-pc/shoe_warehouse_deploy**, root directory `.`. Select Container preset; `Dockerfile.vercel` is detected automatically. Keep production branch `main`; request a Preview from `deploy/vercel-setup`.

Set Preview environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE=require`, `UPLOAD_STORAGE=postgres`, `SESSION_REDIS_URL`. Leave Pusher credentials and `VISION_API_URL` empty initially. Do not commit `.env`. Redeploy after environment changes. Check Preview `/healthz`, login and static assets. Use the Preview HTTPS URL for QR codes; QR links use the current origin and public directory.

Upload product/logo images through the application. New images are stored in `demo_images`; Caddy retrieves missing local copies through `media.php`. Test again after a new deployment. Existing images bundled in Git remain static. Temporary scans also persist to allow cross-instance display; schedule deletion of `assets/img_temp/` rows older than one day using the commented SQL in `hosting.sql`. Old replaced image rows are not automatically pruned.

## 5. Render AI, then Pusher

For local Windows AI with PHP in Docker, install the Python dependencies used by `ai_services/Dockerfile`, then run this in a separate PowerShell terminal from the repo root:

```powershell
$env:VISION_LOCAL_HTTP = '1'
python -m flask --app ai_services/hosted.py run --host 0.0.0.0 --port 5000
```

In the local `.env`, set `VISION_API_URL=http://host.docker.internal:5000/scan`, `VISION_LOCAL_HTTP=1` and leave `VISION_API_TOKEN` empty. Restart the PHP container with `--env-file .env`. This local-only URL sends multipart image bytes; Windows Python never sees `/app/...`. Allow port 5000 through Windows Firewall only for the Docker network. For Vercel leave `VISION_LOCAL_HTTP` unset and use an HTTPS `VISION_API_URL` plus `VISION_API_TOKEN`.

Create a Render Docker web service from this repo, root directory `ai_services`, Dockerfile `Dockerfile`. Configure a randomly generated `VISION_API_TOKEN` in Render and Vercel. Never store it in source. Use enough RAM for CLIP ViT-B-16 and rembg u2net; first startup downloads the models. Optional persistent disk `/models` avoids downloading them again. Start with one worker; health path `/healthz`. Model/vector dimension and image preprocessing remain unchanged.

Set Vercel `VISION_API_URL=https://your-service.onrender.com/scan`. PHP sends multipart image bytes with Bearer authentication; AI returns the vector and processed image. Hosted mode does not accept local paths. The local `python ai_services/api_vector.py` endpoint still accepts paths. The AI image dependencies are currently unpinned: validate a Render build before enabling AI in Preview.

Finally supply `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER`. Only the key/cluster reach the browser. Without credentials, realtime is optional; refresh pages to see updates.

## Acceptance checklist

- Before AI: login/logout for all three roles; reject bad passwords; role permissions; login survives instance replacement with Redis.
- Before AI: empty reports, then reports with manually created demo data; download Excel and open it; QR link opens correct product on Preview/mobile.
- Before AI: create brands/products through non-AI paths where available; verify logos/images after redeployment. Image-recognition actions and any forms requiring vector generation must wait for AI.
- Before AI: manual tickets and FIFO import/export with sufficient stock, partial batches, insufficient stock and cancel paths; compare balances and audit actor IDs. Do not assume success solely from HTTP 200.
- With AI: scan JPEG/PNG, reject invalid input/token, match existing product, unknown product, test background removal, verify vectors remain 512 dimensions and processed image survives redeployment.
- With Pusher: assignment/status changes appear in a second logged-in browser without refresh.

Reference: https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker
