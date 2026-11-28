# Akses Pengguna, Hak Akses Fitur & Login Google

Dokumen ini menjelaskan cara mengatur siapa yang boleh memakai Digincome,
fitur apa saja yang bisa dipakai setiap pengguna, dan bagaimana pengguna masuk.

## 0. Panel admin vs panel aplikasi

Ada dua panel dengan aturan akses berbeda:

| Panel | URL | Siapa yang boleh masuk |
| --- | --- | --- |
| Admin | `/admin` | Hanya akun dengan `users.is_super_admin = true`. |
| Aplikasi | `/app` | Pengguna yang punya workspace (status persetujuan dicek terpisah). |

Akun hasil seeder lokal:

| Email | Password | Peran | Panel |
| --- | --- | --- | --- |
| `admin@digincome.digipro-solution.com` | `password` | Super admin | `/admin` |
| `demo@digincome.digipro-solution.com` | `password` | Pengguna demo dengan data contoh | `/app` |

`demo@digincome.digipro-solution.com` **bukan super admin**. Jika akun ini mencoba login di
`/admin`, Filament menampilkan pesan **“Kredensial yang diberikan tidak dapat
ditemukan”**. Pesan itu memang sengaja umum; email dan password sebenarnya
valid, tetapi `User::canAccessPanel()` menolak panel `admin` karena akun bukan
super admin. Gunakan `admin@digincome.digipro-solution.com` untuk mengelola pengguna, atau masuk
ke `/app` dengan akun demo. Halaman login admin juga menampilkan petunjuk ini.


Setiap akun baru — baik mendaftar lewat email maupun Google — dibuat dengan
status **Menunggu Persetujuan** (`users.access_status = pending`). Pengguna
tetap bisa login, tetapi semua halaman panel `/app` dialihkan ke halaman
`/status` sampai admin membuka aksesnya.

Status yang tersedia:

| Status | Arti |
| --- | --- |
| `pending` | Akun baru, menunggu persetujuan admin. Dashboard terkunci. |
| `active` | Akses penuh ke dashboard (workspace juga harus aktif). |
| `suspended` | Akses ditangguhkan admin; pengguna hanya melihat halaman status. |

Selain status pengguna, workspace juga harus `is_active = true`. Menonaktifkan
workspace lewat resource **Workspace** akan ikut mengunci dashboard.

### Cara admin menyetujui

1. Masuk ke panel `/admin`.
2. Buka menu **Manajemen → Pengguna**. Badge di menu menampilkan **total
   pengguna terdaftar**; arahkan kursor ke badge untuk melihat jumlah yang
   menunggu persetujuan. Di halaman ini juga tampil kartu **Total Pengguna**,
   **Menunggu Persetujuan**, **Aktif**, dan **Ditangguhkan**, plus jumlah
   pendaftar bulan berjalan.
3. Gunakan aksi **Setujui Akses** pada baris pengguna, atau pilih beberapa
   pengguna lalu jalankan **Setujui Akses Terpilih**. Persetujuan juga bisa
   dilakukan dari halaman **Atur Hak Akses** (tombol **Setujui Akun** di kanan
   atas).
4. Untuk mencabut akses, gunakan aksi **Tangguhkan**. Aksi **Aktifkan
   Kembali** muncul untuk akun yang ditangguhkan.
5. Status juga bisa diubah manual lewat form edit pengguna
   (**Status Akses**).

Saat disetujui, `approved_at` diisi otomatis dan workspace pengguna
diaktifkan kembali. Dashboard admin menampilkan statistik **Menunggu
Persetujuan** yang bisa diklik menuju daftar pengguna.

### Alur pengguna

- Mendaftar (email/Google) → otomatis login → diarahkan ke `/status`.
- Halaman status menyegarkan diri setiap 30 detik dan menampilkan langkah
  akun, status persetujuan, serta tombol hubungi admin.
- Setelah admin menyetujui, pengguna membuka `/app` seperti biasa.
- Pengguna bisa keluar dari halaman status lewat tombol **Keluar dan masuk
  dengan akun lain**.

Kode terkait:

- `app/Enums/AccessStatus.php`
- `app/Http/Middleware/EnsureAccountIsApproved.php`
- `app/Models/User.php` (`approve()`, `suspend()`, `hasAccess()`)
- `app/Filament/Admin/Resources/Users/UserResource.php`
- `resources/views/account/status.blade.php`

## 2. Login & registrasi dengan Google

Login Google memakai OAuth 2.0 Authorization Code + PKCE langsung melalui
Laravel HTTP client, tanpa paket tambahan.

### Konfigurasi Google Cloud Console

1. Buka [Google Cloud Console](https://console.cloud.google.com/) dan buat
   project (atau pilih project yang ada).
2. **APIs & Services → OAuth consent screen**:
   - User type: **External**.
   - Isi nama aplikasi, email support, dan domain.
   - Scopes: `openid`, `email`, `profile`.
   - Selama mode testing, tambahkan akun Google penguji.
3. **APIs & Services → Credentials → Create credentials → OAuth client ID**:
   - Application type: **Web application**.
   - Authorized redirect URI:
     - Lokal: `http://localhost:8000/auth/google/callback`
     - Produksi: `https://domain-anda.com/auth/google/callback`
4. Salin Client ID dan Client secret.

### Konfigurasi aplikasi

Kredensial bisa diisi dari **panel admin**, tanpa mengubah `.env`:

1. Masuk ke `/admin` sebagai super admin.
2. Buka **Pengaturan → Login Google**.
3. Tempel **Client ID** dan **Client Secret**, lalu klik **Simpan Pengaturan**.
4. Halaman ini menampilkan **Authorized redirect URI** yang harus didaftarkan di
   Google Cloud Console (bisa disalin langsung).

Kredensial disimpan terenkripsi di tabel `settings` dan diprioritaskan di atas
`.env`. Tombol **Hapus Kredensial** tersedia untuk menonaktifkan kembali.

Alternatif lewat `.env` tetap didukung:

```dotenv
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxxxxxxxxxxxxxxxxxxxxx
# Opsional. Default-nya {APP_URL}/auth/google/callback
GOOGLE_REDIRECT_URI=https://domain-anda.com/auth/google/callback
```

Lalu jalankan:

```bash
php artisan config:clear
```

Variabel ini juga sudah tersedia di `.env.example`. Tombol Google **selalu
tampil** di halaman login dan registrasi. Jika kredensial belum diisi, tombol
berstatus non-aktif dengan keterangan bahwa admin perlu mengaktifkannya.
Landing page menampilkan tombol daftar Google setelah integrasi aktif.

### Perilaku login Google

- Tombol **Masuk dengan Google** tampil di `/app/login`, dan **Daftar dengan
  Google** di `/app/register`. Landing page juga menampilkan tombol daftar
  Google bila kredensial sudah diisi.
- Pengguna baru dari Google dibuat dengan status `pending`, workspace beserta
  kategori/rekening bawaan otomatis dibuat, lalu diarahkan ke `/status`.
- Jika email Google sudah terdaftar, akun lama dihubungkan (`google_id` diisi)
  tanpa membuat duplikat. Kata sandi lama tidak diubah.
- Email Google wajib `email_verified = true`. Jika email sudah terhubung ke
  `google_id` lain, login ditolak.
- Super admin yang login lewat Google diarahkan ke `/admin`; pengguna aktif ke
  `/app`; pengguna pending/ditangguhkan ke `/status`.
- State OAuth dan PKCE verifier disimpan di session, sekali pakai, dan
  dilindungi rate limit `20/menit` per IP.

Kode terkait:

- `app/Http/Controllers/Auth/GoogleController.php`
- `app/Support/GoogleOAuth.php` (resolusi kredensial: database → `.env`)
- `app/Filament/Admin/Pages/GoogleLoginSettings.php`
- `app/Models/Setting.php` + migrasi `create_settings_table`
- `routes/web.php` (`auth.google.redirect`, `auth.google.callback`)
- `resources/views/filament/auth/google-login.blade.php`
- `config/services.php` (`services.google`)

### Pengujian

```bash
php artisan test --filter='AccessApprovalTest|GoogleLoginTest|GoogleSettingsTest'
```

Tes Google memakai `Http::fake()`, jadi tidak membutuhkan kredensial asli.

## 3. Pengaturan pengguna & hak akses fitur

### Menu Pengaturan di panel aplikasi

Panel `/app` sekarang punya grup navigasi **Pengaturan** dengan dua halaman:

| Halaman | Isi |
| --- | --- |
| **Profil Saya** (`/app/profile`) | Ubah nama, email, dan kata sandi akun sendiri. |
| **Hak Akses** (`/app/settings/feature-access`) | Daftar fitur yang aktif/terkunci untuk akun yang sedang masuk, lengkap dengan progress dan kontak admin. |

Pengguna biasa **tidak bisa mengubah** hak aksesnya sendiri. Halaman Hak Akses
bersifat informasi; perubahan hanya bisa dilakukan admin.

### Mengatur hak akses (admin)

1. Masuk ke panel `/admin` sebagai super admin.
2. Buka **Manajemen → Pengguna**.
3. Klik tombol header **Atur Hak Akses**, pilih pengguna (termasuk akun baru
   yang masih *pending*), lalu klik **Buka Pengaturan**. Bisa juga klik kolom
   **Hak Akses** atau aksi **Atur Hak Akses** pada baris pengguna.
4. Halaman `/admin/users/{id}/access` menampilkan status akun, tanggal daftar,
   workspace, dan jumlah fitur aktif. Nyalakan/matikan toggle per fitur
   (dikelompokkan **Keuangan**, **Perencanaan**, **Kekayaan**), lalu klik
   **Simpan Hak Akses**.
5. Jika akun masih **Menunggu Persetujuan**, klik **Setujui Akun** di kanan
   atas. Jika akun aktif, tombol **Tangguhkan** tersedia; jika ditangguhkan,
   tombol berubah menjadi **Aktifkan Kembali**.
6. Tombol **Pilih Pengguna** memindahkan halaman ke akun lain tanpa kembali ke
   daftar. Tombol **Aktifkan Semua** dan **Kunci Semua** tersedia untuk
   perubahan cepat.
7. Hak akses juga bisa diatur langsung dari form **Tambah/Edit Pengguna** di
   bagian **Hak Akses Fitur**.

Fitur yang bisa diatur: Transaksi, Kategori, Rekening, Anggaran, Transaksi
Rutin, Aset, dan Utang. Dashboard dan Pengaturan selalu bisa dibuka agar
pengguna tetap melihat alasan fitur terkunci.

Hak akses disimpan di kolom JSON `users.feature_access`. Nilai `null` berarti
seluruh fitur aktif. Pengguna baru otomatis mendapat semua fitur, lalu admin
bisa mencabut satu per satu. Super admin selalu memiliki semua fitur.

### Perilaku saat fitur dikunci

- Menu fitur yang dicabut tetap tampil di sidebar dengan ikon gembok dan badge
  **Terkunci**; klik menu tersebut diarahkan ke halaman Hak Akses.
- URL resource (misalnya `/app/transactions`) mengembalikan **403** meskipun
  diketik langsung.
- Widget dashboard terkait tidak dirender (transaksi, rekening, anggaran,
  transaksi rutin), dan tombol **Tambah Transaksi** disembunyikan.
- Dashboard menampilkan callout **Sebagian fitur terkunci** berisi daftar fitur
  yang belum diaktifkan.
- Data keuangan tidak dihapus; setelah fitur diaktifkan kembali, data dan menu
  muncul lagi tanpa restart aplikasi.

Kode terkait:

- `app/Enums/AppFeature.php` (daftar fitur, label, grup, ikon)
- `app/Models/User.php` (`canUseFeature()`, `setFeatureAccess()`, `lockedFeatures()`)
- `app/Filament/Admin/Resources/Users/Pages/ManageUserAccess.php`
- `app/Filament/Admin/Resources/Users/UserResource.php`
- `app/Filament/Admin/Widgets/UserStatsOverview.php` (statistik pendaftar di halaman Pengguna)
- `app/Filament/App/Pages/Settings/FeatureAccess.php`
- `app/Filament/App/Pages/Settings/Profile.php`
- `app/Providers/Filament/AppPanelProvider.php` (grup Pengaturan, menu terkunci)
- `resources/views/filament/app/pages/feature-access.blade.php`
- Migrasi `2026_11_28_000007_add_feature_access_to_users_table`

### Pengujian

```bash
php artisan test --filter='AccessApprovalTest|FeatureAccessTest|GoogleLoginTest|GoogleSettingsTest'
```
