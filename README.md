# TempMail — Inbox Permanen Self-Hosted

Layanan inbox email permanen berbasis **Laravel 13 + MySQL** (berjalan native di mini PC) dengan penerimaan email melalui **Cloudflare Email Routing + Cloudflare Worker** (tanpa perlu membuka port 25 atau IP publik).

Arsitektur penerimaan dan parser MIME mengadopsi konsep dari [DreamsHive/cloakmail](https://github.com/DreamsHive/cloakmail) (Lisensi MIT).

## Arsitektur

```text
Pengirim
  → Cloudflare Email Routing (Catch-All pada domain khusus)
  → Cloudflare Worker (worker/)
      1. Parse MIME dengan postal-mime
      2. Tolak lampiran berbahaya (.exe, .bat, .ps1, dll.)
      3. Buffer ke D1 (outbox_emails)
      4. POST bertanda tangan HMAC-SHA256 ke webhook (retry otomatis tiap 5 menit via cron)
  → Cloudflare Tunnel (ingest.<domain>)
  → Laravel POST /api/ingest → MySQL + storage/app/private/attachments

Browser
  → Cloudflare Tunnel (inbox.<domain>) / Lokal
  → Laravel Web UI (Login standar + SSO Damai Jaya /app) → MySQL
```

---

## 1. Instalasi di Mini PC (Laravel + MySQL)

### Prasyarat
- PHP 8.3+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`)
- MySQL 8.0+ / MariaDB
- Composer

### Langkah Setup
```bash
cp .env.example .env
composer install --no-dev --optimize-autoloader
php artisan key:generate
```

Edit `.env`:
- `APP_URL=https://inbox.<domain>`
- `DB_CONNECTION=mysql`, `DB_DATABASE=tempmail`, `DB_USERNAME=...`, `DB_PASSWORD=...`
- `MAIL_DOMAIN=<domain-khusus-tempmail>`
- `INGEST_HMAC_SECRET=<random-secret-minimal-32-karakter>`
- `ACCEPT_POLICY=registered_only` (`registered_only` atau `accept_all`)
- `RETENTION_DAYS=0` (`0` = simpan selamanya)
- `MAX_MESSAGES_PER_ADDRESS=0` (`0` = tanpa batas)

Buat database MySQL `tempmail` (charset `utf8mb4_unicode_ci`), lalu jalankan migrasi & seeder admin lokal:
```bash
php artisan migrate --seed --force
```

Akun admin default di luar SSO:
- Email: `admin@tempmail.local` (atau sesuai `ADMIN_EMAIL` di `.env`)
- Password: `TempMailAdmin123!` (atau sesuai `ADMIN_PASSWORD` di `.env` — **wajib diganti** setelah login pertama)

Konfigurasi SSO Damai Jaya (`/app`) dapat diisi melalui `.env` (`SSO_*`) atau lewat menu **Administrator → SSO Damai Jaya** (`/admin/sso`).

### Scheduler Retensi (Opsional jika `RETENTION_DAYS > 0`)
Tambahkan cron tiap menit di mini PC (atau Task Scheduler di Windows):
```bash
* * * * * cd /path/to/tempmail && php artisan schedule:run >> /dev/null 2>&1
```
Untuk menjalankan pembersihan secara manual:
```bash
php artisan tempmail:prune
```

---

## 2. Setup Cloudflare Worker (`worker/`)

```bash
cd worker
npm install
cp wrangler.toml.example wrangler.toml
```

1. Buat database D1:
   ```bash
   npx wrangler d1 create tempmail-outbox
   ```
   Salin `database_id` hasil output ke `worker/wrangler.toml`.
2. Jalankan migrasi D1:
   ```bash
   npm run migrate:remote
   ```
3. Set `INGEST_URL` di `worker/wrangler.toml` ke `https://ingest.<domain>/api/ingest`.
4. Simpan secret HMAC (harus sama persis dengan `INGEST_HMAC_SECRET` di `.env` Laravel):
   ```bash
   npx wrangler secret put INGEST_HMAC_SECRET
   ```
5. Deploy Worker:
   ```bash
   npm run deploy
   ```
6. Di Dashboard Cloudflare zone domain khusus Anda:
   - Aktifkan **Email Routing**.
   - Atur **Catch-All address** → Action: **Send to a Worker** → pilih `tempmail-ingest`.

### Cloudflare Tunnel (`cloudflared`)
Arahkan dua hostname ke web server lokal yang melayani folder `public/`:
- `inbox.<domain>` → `http://127.0.0.1:<port>` (disarankan dilindungi Cloudflare Access + Login Laravel)
- `ingest.<domain>` → `http://127.0.0.1:<port>` (endpoint `/api/ingest` sudah dilindungi validasi HMAC + replay window 5 menit)

> **Catatan Batas Cloudflare:** Cloudflare Email Routing mendukung ukuran pesan mentah hingga 25 MB, sedangkan Worker memiliki batas memori 128 MB dan payload D1 terbatas. `worker/` membatasi lampiran per file default 5 MB (`MAX_ATTACHMENT_BYTES`).

---

## 3. Backup & Pemulihan

### Backup
```bash
# 1. Backup database MySQL
mysqldump -u root -p --single-transaction tempmail > backup_tempmail_$(date +%F).sql

# 2. Backup lampiran & .env
tar -czf backup_attachments_$(date +%F).tar.gz storage/app/private/attachments .env
```

### Pemulihan di Mesin Baru
```bash
mysql -u root -p tempmail < backup_tempmail_YYYY-MM-DD.sql
tar -xzf backup_attachments_YYYY-MM-DD.tar.gz
php artisan migrate --force
```

---

## 4. Pengujian

```bash
php artisan test
cd worker && npm run typecheck
```
