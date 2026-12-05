# SIPINJAM-LAB — Sistem Informasi Peminjaman Alat Laboratorium

**SIPINJAM-LAB** adalah aplikasi web berbasis **Laravel 13** untuk mengelola inventaris dan peminjaman alat laboratorium secara terpadu, aman, dan terstruktur bagi **Admin**, **Laboran**, dan **Peminjam (Mahasiswa)**.

---

## Fitur Utama

- **Katalog & Pencarian Alat**: Halaman landing page publik dengan statistik nyata dari database, katalog populer, ilustrasi alat, pencarian nama/kode, dan filter kategori.
- **Autentikasi & Keamanan**: Login dengan pembatasan gagal login (*rate limit* 3 kali, blokir sementara 15 menit), registrasi mahasiswa (`ROLE_PEMINJAM` otomatis), serta manajemen profil dan ganti password.
- **Alur Peminjaman Tervalidasi**: Pengajuan dengan pengecekan stok harian (`Peminjaman::puncakTerpakai`), ubah dan batalkan pengajuan selama status masih `menunggu`, persetujuan/penolakan oleh Laboran/Admin, serah terima (`dipinjam`), dan pengembalian (`dikembalikan`).
- **Notifikasi & Riwayat Aktivitas**: Notifikasi berbasis database per pengguna dan log aktivitas transaksi peminjaman.
- **Rekap & Cetak Laporan**: Filter periode tanggal, status, dan alat dengan tampilan cetak (`@media print`) untuk Admin dan Laboran.
- **Desain Navy & Sky Blue**: Mendukung **Light Mode** dan **Dark Mode** dengan penyimpanan preferensi tema serta tampilan responsif (desktop, tablet, mobile).

---

## Teknologi & Persyaratan Sistem

- **PHP**: `^8.3` (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`)
- **Framework**: Laravel `^13.17`
- **Database**: MySQL 8.0+ / MariaDB 10.6+ (SQLite `:memory:` untuk PHPUnit)
- **Frontend**: Blade, Tailwind CSS 4, Vite 8, Node.js 20+ & npm
- **Dependency Manager**: Composer 2.x

---

## Instalasi Lokal dari Awal

1. **Clone repositori & masuk ke direktori proyek**
   ```bash
   cd sipinjam-lab
   ```
2. **Pasang dependensi PHP & Node.js**
   ```bash
   composer install
   npm install
   ```
3. **Siapkan file environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. **Konfigurasi database pada `.env`**
   Sesuaikan `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
5. **Jalankan migration secara aman**
   ```bash
   php artisan migrate
   ```
6. **Isi data awal (opsional untuk pengembangan lokal)**
   ```bash
   php artisan db:seed
   ```
7. **Bangun aset Vite & jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Untuk mode pengembangan dengan hot-reload CSS/JS, jalankan `npm run dev` pada terminal terpisah.

---

## Akun Demo (`UserSeeder`)

| Role | Nama | Email | Password | NIM |
| --- | --- | --- | --- | --- |
| **Admin** | Administrator Laboratorium | `admin@sipinjam.lab` | `password123` | `-` |
| **Laboran** | Petugas Laboran | `laboran@sipinjam.lab` | `password123` | `-` |
| **Peminjam** | Rafa Fadhilah | `peminjam@sipinjam.lab` | `password123` | `24051130041` |
| **Peminjam** | Apip | `apip@sipinjam.lab` | `password123` | `24051130042` |

---

## Struktur Direktori Penting

- `app/Http/Controllers/`: `AuthController`, `AlatController`, `AlatManageController`, `UserManageController`, `PeminjamanManageController`, `DashboardController`, `ProfileController`, `LaporanController`, `NotifikasiController`.
- `app/Http/Middleware/RoleMiddleware.php`: Middleware otorisasi berbasis role (alias `role` pada `bootstrap/app.php`).
- `app/Policies/PeminjamanPolicy.php`: Policy kepemilikan dan hak aksi transaksi peminjaman.
- `app/Models/`: `User`, `Alat`, `Peminjaman`, `AktivitasPeminjaman`.
- `app/Services/PeminjamanLogger.php`: Pencatatan aktivitas & pengiriman notifikasi database.
- `database/migrations/` & `database/seeders/`: Skema tabel dan data awal.
- `resources/views/` & `resources/css/`: Template Blade dan sistem desain Navy & Sky Blue (`tokens.css`, `components.css`).
- `tests/Feature/SipinjamLabTest.php`: Pengujian fitur autentikasi, otorisasi, policy, dan alur peminjaman.

---

## Arsitektur Keamanan & Hak Akses (Job 6)

### Matriks Hak Akses Role

| Fitur / Route | Guest | Peminjam | Laboran | Admin |
| --- | :---: | :---: | :---: | :---: |
| Katalog & Detail Alat (`/alat`, `/alat/hasil`, `/alat/{id}`) | Ya | Ya | Ya | Ya |
| Login & Register (`/login`, `/register`) | Ya | Redirect | Redirect | Redirect |
| Profil & Notifikasi (`/profil`, `/notifikasi`) | Tidak | Ya | Ya | Ya |
| Ajukan, Ubah, Batalkan Peminjaman (milik sendiri, `menunggu`) | Tidak | Ya | Tidak | Tidak |
| Riwayat Peminjaman Saya (`/peminjam/riwayat`) | Tidak | Ya | Tidak | Tidak |
| Semua Transaksi, Setujui, Tolak, Serahkan, Kembalikan | Tidak | Tidak | Ya | Ya |
| Laporan & Aktivitas (`/laporan`, `/aktivitas`) | Tidak | Tidak | Ya | Ya |
| Manajemen Alat & Pengguna (`/admin/alat`, `/admin/users`) | Tidak | Tidak | Tidak | Ya |

### `RoleMiddleware`
Terdaftar dengan alias `role` di `bootstrap/app.php`. Pengguna yang belum login diarahkan ke `route('login')`. Pengguna yang login dengan role tidak sesuai ditolak dengan **HTTP 403 Forbidden** (atau JSON 403 untuk request JSON). Mendukung multi-role seperti `role:laboran,admin`.

### `PeminjamanPolicy`
- `view`: Admin, Laboran, atau pemilik (`peminjaman.user_id === user.id`). Data lama dengan `user_id = NULL` hanya dapat dilihat petugas.
- `update` & `delete`: Admin, atau pemilik selama status masih `menunggu`.
- `review`: Khusus Admin dan Laboran (`setujui`, `tolak`, `serahkan`, `kembalikan`).

### Relasi `User` & `Peminjaman`
- `User` memiliki `hasMany(Peminjaman::class, 'user_id')`.
- `Peminjaman` memiliki `belongsTo(User::class, 'user_id')`.
- Kolom `peminjaman.user_id` bersifat `nullable` dengan `nullOnDelete()` untuk menjaga kompatibilitas data lama dan riwayat transaksi. Nilai `user_id` saat pengajuan selalu diambil dari `Auth::user()->id`.

### Alur Status Peminjaman
`menunggu` &rarr; `disetujui` &rarr; `dipinjam` &rarr; `dikembalikan` (atau `ditolak` oleh Laboran/Admin, atau `dibatalkan` oleh Peminjam saat masih `menunggu`).

---

## Pengujian

Konfigurasi `phpunit.xml` menggunakan `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:` sehingga aman dan tidak menyentuh database MySQL utama:

```bash
php artisan test
```

---

## Troubleshooting & Persiapan Deployment

- **Vite manifest not found**: Jalankan `npm run build`.
- **Tabel `notifications` / `aktivitas_peminjaman` belum ada**: Jalankan `php artisan migrate`.
- **Persiapan Hosting Produksi**: Lihat panduan lengkap pada [DEPLOYMENT.md](file:///d:/praktik-aplikasi-web/sipinjam-lab/DEPLOYMENT.md).
