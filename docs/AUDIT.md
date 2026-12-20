# Audit CloakMail & Arsitektur Final (Fase 0)

Tanggal: 9 Desember 2026  
Referensi upstream: `https://github.com/DreamsHive/cloakmail` (Lisensi: MIT)

## 1. Hasil Audit `DreamsHive/cloakmail`

Struktur upstream terdiri dari 3 paket utama:
- `packages/cloudflare`: Cloudflare Worker (`email()`, `fetch()`, `scheduled()`) + D1 + R2.
- `packages/server`: SMTP server standalone (Node/Bun).
- `packages/web`: Frontend SvelteKit.

Temuan penting dari `packages/cloudflare`:
1. **Entrypoint (`src/worker.ts`)**:
   - `email(message: ForwardableEmailMessage, env, ctx)` membaca stream `message.raw` lewat `new Response(message.raw).arrayBuffer()`, lalu mem-parse MIME menggunakan `postal-mime` (`^2.4.3`).
   - **Envelope truth**: `email.ts` memakai `message.to` dan `message.from` (envelope SMTP) sebagai sumber kebenaran, bukan header `parsed.to`/`parsed.from` yang bisa di-spoof.
   - `scheduled()` di upstream dipakai untuk menyapu row kadaluarsa (`deleteExpired`) di D1 + R2.
2. **Spam Gate (`src/spam.ts`)**:
   - Memeriksa ekstensi lampiran berbahaya (`.exe`, `.bat`, `.cmd`, `.scr`, `.pif`, `.com`, `.vbs`, `.js`, `.wsh`, `.ps1`) sebelum disimpan.
3. **Penyimpanan & Lampiran (`src/email.ts`, `src/store.ts`, `migrations/0001_init.sql`)**:
   - Upstream hanya menyimpan `text_body`, `html_body`, `headers_json` (dan offload body besar ke R2) dengan `expires_at_ms` (TTL).
   - Upstream **belum** menyimpan file lampiran ke database/disk; lampiran hanya diperiksa di `spam.ts`.
4. **Deteksi OTP & UI (`packages/web`)**:
   - Upstream fokus pada inbox sementara dengan countdown TTL dan polling API Worker.

## 2. Penyesuaian Arsitektur Target (Deal)

Berdasarkan diskusi dan kebutuhan integrasi **SSO ERP (`/app`)** serta infrastruktur mini PC:

1. **Mini PC (Native, tanpa Docker) — Laravel 13 + MySQL Lokal**:
   - Mengambil kerangka UI, Tailwind CSS v4, Auth, dan integrasi **SSO `/app`** (`SsoController`, `AuthController`, `AdminUserController`, `layouts/app.blade.php`) dari template `/tebar`.
   - Modul bisnis `/tebar` (`posts`, `gallery`, `workspace`, `drafts`, `TEBAR_API_*`) tidak ikut dibawa.
   - Menangani dalam satu aplikasi:
     - **Ingest API (`POST /api/ingest`)**: validasi `X-Timestamp` (maks 5 menit), `X-Signature` (HMAC-SHA256), `X-Idempotency-Key`, filter `ACCEPT_POLICY` (`registered_only` / `accept_all`), simpan ke MySQL + folder lampiran di `storage/app/attachments`.
     - **Web UI & Read API**: manajemen alamat permanen/custom, daftar email, preview HTML sandboxed, ekstraksi kode OTP, pencarian/filter.
     - **Retensi**: Laravel Scheduler (`RETENTION_DAYS`, `MAX_MESSAGES_PER_ADDRESS`).
2. **Cloudflare Edge (`worker/`) — Worker TypeScript Ramping**:
   - Tidak mem-fork penuh `packages/cloudflare` (karena 80% berisi API D1/R2 dan cron TTL).
   - Mengadopsi pola `email.ts` + `spam.ts` (`postal-mime`, `message.to`/`message.from`, filter ekstensi berbahaya), ditambah:
     - Ekstraksi `Message-ID` & `idempotencyKey = sha256(messageId | to)`.
     - Ekstraksi lampiran (`filename`, `mimeType`, `size`, `contentBase64`) dengan batas ukuran aman.
     - **Outbox D1 (`outbox_emails`)**: semua email catch-all ditampung dulu di D1 sebelum/saat dikirim ke webhook Laravel (menjamin 0 email hilang saat tunnel/mini PC mati).
     - **`scheduled()` retry**: mencoba ulang pengiriman baris outbox dengan backoff hingga Laravel membalas `200 OK`, barulah baris outbox dihapus.

## 3. Penyesuaian Skema MySQL (dari PostgreSQL di PRD)

- `BIGSERIAL` → `BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`).
- `UNIQUE (local_part, domain)` & `idempotency_key` → gunakan `VARCHAR(64)` / `VARCHAR(255)` (bukan `TEXT`) agar valid sebagai unique index di MySQL.
- `text_body` & `html_body` → gunakan `LONGTEXT` (kapasitas > 64 KB) dengan charset `utf8mb4_unicode_ci`.
- `TIMESTAMPTZ` → `TIMESTAMP` (disimpan UTC oleh Laravel).
