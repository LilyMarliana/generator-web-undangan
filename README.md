# Wedding Website Prompt Generator

Sistem web untuk membuat *prompt* undangan pernikahan digital yang siap digunakan oleh AI developer. Dilengkapi dengan sistem autentikasi (user & admin), dashboard terpisah, kuota harian, dan manajemen file upload.

---

## ✨ Fitur Utama

- **🔐 Sistem Autentikasi** — Registrasi & login terpisah untuk user dan admin, lewat Supabase Auth (email/password dan Google OAuth)
- **📊 Dashboard User** — Generate prompt, simpan, edit, hapus prompt sendiri
- **⚙️ Dashboard Admin** — Lihat statistik, semua user, dan semua prompt yang dibuat
- **📊 Kuota Harian** — 5 prompt per user per hari (reset otomatis)
- **📁 Manajemen File** — Upload foto (2MB) & musik (5MB), otomatis hapus saat prompt dihapus
- **🎨 Generator Prompt** — Form lengkap (nama, tanggal, lokasi, tema, visual style, elemen pilihan)
- **🔌 API RSVP & Ucapan** — Endpoint publik, API key unik per prompt, untuk website HTML yang di-generate AI

---

## 🚀 Cara Menjalankan & Menggunakan

1. Buka halaman utama
2. Daftar akun baru atau login dengan akun Google
3. Masuk ke **Dashboard User** → klik **Generator Baru**
4. Isi data pasangan dan pilih elemen yang ingin ditampilkan
5. Klik **Generate Prompt**, salin hasilnya, atau simpan ke dashboard
6. Kelola prompt (edit/hapus) dari **Prompt Saya**

> Admin masuk ke dashboard terpisah untuk melihat semua data pengguna dan penggunaan prompt.

---

## 🛠️ Teknologi yang Digunakan

- **PHP 8** (native, tanpa framework) + PDO
- **MySQL / MariaDB**
- HTML5, CSS3, JavaScript (Vanilla JS)

---

## 📦 Cara Instalasi

### 1. Prasyarat

- PHP **8.0+**
- MySQL **8.0+** atau MariaDB
- Web server (Apache / Nginx / XAMPP / Laragon)

### 2. Setup database

Buat database lalu impor skema. Lewat CLI MySQL:

```bash
mysql -u root -p < schema.sql
```

Atau buat manual di phpMyAdmin: buat database dengan ekspor impor file `schema.sql`. Schema otomatis membuat tabel `users`, `prompts`, dan `quota_logs`.

### 3. Konfigurasi

Edit file `config.php` sesuai koneksi DB dan domain kamu:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wedding_gen_db');
define('BASE_URL', 'http://localhost/nama-folder-project');
```

Isi juga konfigurasi Supabase Auth:

```php
define('SUPABASE_URL', 'https://project-anda.supabase.co');
define('SUPABASE_KEY', 'sb_publishable_...');
```

- `SUPABASE_URL` diambil dari Supabase Dashboard → Settings → API → Project URL
- `SUPABASE_KEY` bisa berupa publishable key (`sb_publishable_...`) atau anon key (`eyJ...`)

> `config.php` sudah masuk `.gitignore`, jadi kredensial asli tidak ikut ter-commit ke repo.

Bila `SUPABASE_URL` masih kosong, aplikasi otomatis jatuh ke autentikasi lokal MySQL (`password_hash` / `password_verify`) supaya development tetap jalan tanpa Supabase.

### 3b. Konfigurasi Supabase (opsional, untuk Google login)

1. Di Supabase Dashboard → **Authentication** → **URL Configuration**, isi **Site URL** dengan base URL aplikasi lalu tambahkan **Redirect URLs** milikmu, misalnya `http://localhost/nama-folder-project/**`
2. Di **Authentication** → **Providers** → **Google**, aktifkan provider-nya lalu isi Client ID dan Client Secret dari Google Cloud Console
3. Di Google Cloud Console → **Credentials** → OAuth 2.0 Client ID, tambahkan redirect URI:
   ```
   https://project-anda.supabase.co/auth/v1/callback
   ```

Alur login memakai PKCE, jadi `redirect_to` ke aplikasi sendiri sudah ditangani otomatis oleh `pages/auth.php`.

### 4. Deploy

Letakkan seluruh folder project ke web root server (contoh Laragon: `C:\laragon\www\`).

### 5. Akun awal

Tidak ada akun demo yang dibuat otomatis. Daftar lewat halaman **Daftar** atau tombol **Daftar dengan Google**, lalu masuk lewat halaman **Masuk**.

Untuk membuat akun admin, ubah kolom `role` menjadi `admin` pada baris user di tabel `users` (misalnya lewat phpMyAdmin atau HeidiSQL).

---

## ⭐ Fitur Premium (undangan otomatis + hosting)

Paket di atas Pro. Setelah prompt jadi, pengguna Premium bisa menekan **Buat Otomatis**: Gemini membuat undangan HTML lengkap, lalu di-hosting di `/i/<slug>`.

| Paket | Harga | Masa aktif | Kuota pembuatan AI |
|-------|-------|------------|--------------------|
| Premium 7 Hari  | Rp 38.000 | 7 hari  | 3 kali  |
| Premium 14 Hari | Rp 45.000 | 14 hari | 5 kali  |
| Premium 30 Hari | Rp 50.000 | 30 hari | 10 kali |

**Cara kerja**
1. `premium_create.php` memeriksa CSRF, kepemilikan prompt, paket aktif, dan tidak ada job berjalan, lalu mengurangi kuota dan membuat baris `hosted_invitations` dalam satu transaksi.
2. Pekerja CLI `generate_invitation.php` dijalankan di latar belakang, memanggil Gemini, memvalidasi HTML, dan menyimpannya ke S3 (`hosted/<slug>.html`). Kalau gagal, kuota dikembalikan satu kali.
3. Browser memantau status lewat `premium_status.php`.
4. `i.php` menyajikan undangan hanya selama paket Premium pemilik masih aktif; setelah itu HTTP 410.

**Keamanan hasil AI**: halaman `/i/` dikirim dengan Content-Security-Policy ketat (sandbox, tanpa form-action, skrip hanya dari cdnjs/jsdelivr), `nosniff`, dan tanpa cookie sesi.

**Pemasangan di server**
1. Jalankan `migration_premium.sql` pada database.
2. Isi `GEMINI_API_KEY` dan `MIDTRANS_SIGNATURE_KEY` di config (di luar repo, jangan di-commit).
3. Salin `deploy/generate_invitation.php` ke `/opt/invitia/` (direktori 750, berkas 640, pemilik root:www-data).
4. Pastikan `/usr/bin/php` ada dan fungsi `exec()` tidak dinonaktifkan.
5. Gunakan `STORAGE_DRIVER = 's3'` dengan izin PutObject/GetObject pada `hosted/*`.
6. Pastikan `.htaccess` memuat aturan `/i/<slug>` dan config tidak memulai sesi untuk `i.php` dan `generate_invitation.php` (lihat `config-example.php`).

## ⚠️ Batasan Upload

| Media  | Format                | Ukuran Maks |
|--------|-----------------------|-------------|
| Gambar | jpg, jpeg, png        | 2 MB        |
| Musik  | mp3                   | 5 MB        |

> **Catatan musik:** upload musik membutuhkan `ffmpeg` dan fungsi `exec()` aktif. Musik dikonversi ke MP3 stereo 96 kbps (maks. 5 menit). Jika keduanya tidak tersedia, upload musik ditolak; upload foto tidak terpengaruh.

---

## 🔌 API RSVP & Ucapan Tamu

Setiap prompt yang disimpan otomatis mendapat **API key unik**. Website undangan (yang dibuat dari prompt) bisa terhubung ke API ini untuk menyimpan & menampilkan RSVP serta ucapan tamu secara real-time.

### Base URL

```
{BASE_URL}/api.php
```

### Autentikasi

Seluruh request memerlukan `api_key` di query parameter. API key didapat dari dashboard user setelah prompt disimpan.

### Endpoints

| Method | Endpoint | Fungsi |
|--------|----------|--------|
| GET | `api.php?action=info&api_key=KEY` | Ambil nama pengantin |
| GET | `api.php?action=rsvp&api_key=KEY` | Lihat semua RSVP |
| POST | `api.php?action=rsvp&api_key=KEY` | Simpan RSVP |
| GET | `api.php?action=wish&api_key=KEY` | Lihat semua ucapan |
| POST | `api.php?action=wish&api_key=KEY` | Simpan ucapan |

### Contoh POST RSVP

```
POST /api.php?action=rsvp&api_key=KEY
Content-Type: application/json

{ "name": "Budi", "attending": "hadir", "guests": 2, "message": "Selamat!" }
```

Nilai `attending`: `hadir` | `tidak_hadir` | `belum_pasti`

### Contoh POST Ucapan

```
POST /api.php?action=wish&api_key=KEY
Content-Type: application/json

{ "name": "Sari", "message": "Semoga langgeng!" }
```

### Format Response

Semua endpoint return JSON:

```json
{ "success": true, "data": [...] }
```

Error:

```json
{ "success": false, "error": "pesan error" }
```

### Contoh javascript

```js
const KEY = 'API_KEY_ANDA';
const BASE = 'https://domain-anda/api.php';

// Simpan RSVP (WAJIB cek response.ok && data.success)
async function submitRSVP(payload) {
    const res = await fetch(`${BASE}?action=rsvp&api_key=${KEY}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
        // tampilkan error
        return;
    }
    // sukses
}

// Lihat daftar ucapan
const res = await fetch(`${BASE}?action=wish&api_key=${KEY}`);
const data = await res.json();
if (res.ok && data.success && Array.isArray(data.data)) {
    renderWishes(data.data);
}
```

### Catatan

- Props **read**: GET publik tanpa zona (siapapun dengan api_key bisa baca RSVP/ucapan — kekhasan undangan tamu melihat ucapan).
- CORS `*` diaktifkan agar bisa dipanggil dari HTML statis di domain lain.
- Data RSVP/ucapan otomatis terhapus bila prompt dihapus (FK CASCADE).

---

## 📁 Struktur Proyek

```text
generator-web-uandangan/
├── config.php              # Konfigurasi DB + BASE_URL + Supabase (gitignored)
├── config-example.php      # Template konfigurasi
├── schema.sql              # Skema database (users, prompts, quota_logs, rsvps, wishes)
├── migration_api.sql       # Migrasi tambahan (API key + RSVP/Wishes)
├── api.php                 # Public API RSVP & Ucapan Tamu
├── index.php               # Halaman utama (landing)
├── lib/
│   ├── auth.php            # Session, login, logout, guard role
│   └── supabase.php        # Client Supabase Auth (sign in/up, OAuth PKCE)
├── pages/
│   ├── login.php           # Login (Supabase Auth + Google OAuth)
│   ├── register.php        # Registrasi user baru
│   ├── auth.php            # Handler redirect & callback OAuth
│   ├── user/               # Dashboard & generator untuk user
│   │   ├── dashboard.php
│   │   ├── generator.php
│   │   ├── save.php
│   │   ├── edit.php
│   │   ├── delete.php
│   │   └── upload.php
│   └── admin/              # Dashboard & manajemen untuk admin
│       ├── dashboard.php
│       ├── users.php
│       └── prompts.php
└── assets/
    ├── style.css           # Stylesheet halaman publik
    ├── auth.css            # Stylesheet login & register (tema terang/gelap)
    ├── theme.js            # Toggle tema terang/gelap
    ├── theme-init.js       # Terapkan tema tersimpan sebelum render
    ├── pw-toggle.js        # Toggle visibilitas password
    └── (*.jpg, *.png, *.mp3)  # File upload (tidak masuk git)

