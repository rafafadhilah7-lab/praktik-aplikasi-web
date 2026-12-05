# Panduan Deployment Produksi — SIPINJAM-LAB

Dokumen ini berisi panduan persiapan dan langkah aman untuk memasang **SIPINJAM-LAB** (Laravel 13) ke server hosting dengan domain sendiri.

---

## 1. Persyaratan Server Hosting

- **PHP**: `8.3` atau lebih tinggi (`composer.json` mensyaratkan `"php": "^8.3"`).
- **Ekstensi PHP Wajib**:
  - `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`, `curl`, `zip`.
- **Database**: MySQL 8.0+ atau MariaDB 10.6+.
- **Web Server**: Apache (`mod_rewrite` aktif dengan `public/.htaccess`) atau Nginx.
- **Document Root**: **WAJIB diarahkan ke folder `public/`**, bukan root proyek, agar `.env`, `app/`, dan `vendor/` tidak dapat diakses publik.

---

## 2. Konfigurasi `.env` Produksi

Salin `.env.example` menjadi `.env` di server produksi, lalu sesuaikan nilai berikut (jangan pernah menyalin `.env` lokal atau menaruh kredensial di Git):

```env
APP_NAME="SIPINJAM-LAB"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.ac.id

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_produksi
DB_USERNAME=user_database_produksi
DB_PASSWORD=password_database_kuat

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

> **Catatan**: Pastikan `APP_KEY` dibuat di server dengan `php artisan key:generate --force` dan `APP_DEBUG=false` selalu aktif di produksi.

---

## 3. Build Aset & Dependensi

Jika membangun aset di komputer lokal atau CI sebelum upload (atau langsung di server SSH):

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Pastikan direktori `public/build/` beserta `manifest.json` ikut terpasang di server.

---

## 4. Langkah Deployment di Server (SSH)

1. **Atur izin direktori writable** (Linux):
   ```bash
   chmod -R 775 storage bootstrap/cache
   ```
2. **Jalankan migration secara aman** (jangan pernah menjalankan `migrate:fresh` atau `db:wipe` di produksi):
   ```bash
   php artisan migrate --force
   ```
3. **Buat symbolic link storage** (jika diperlukan):
   ```bash
   php artisan storage:link
   ```
4. **Aktifkan cache konfigurasi, route, dan view**:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. **Jika menggunakan akun awal produksi**: buat akun Admin secara manual atau jalankan `UserSeeder` hanya jika database masih kosong, lalu **segera ubah seluruh password default**.

---

## 5. Catatan Khusus Hosting Gratis & Subdomain Gratis

Banyak layanan *shared hosting* gratis memiliki keterbatasan teknis yang wajib diperiksa **sebelum** mengunggah aplikasi:

1. **Versi PHP Wajib 8.3+**: Laravel 13 (`"php": "^8.3"`) tidak akan berjalan pada hosting gratis yang hanya menyediakan PHP 8.1 atau 8.2. Periksa panel hosting (Select PHP Version) terlebih dahulu.
2. **Tidak Ada Akses SSH / Composer**:
   - Jalankan `composer install --no-dev --optimize-autoloader` dan `npm run build` di komputer lokal terlebih dahulu, lalu unggah folder `vendor/` dan `public/build/` bersama proyek.
   - **JANGAN PERNAH** mengunggah file `.env` ke GitHub. Buat/edit file `.env` langsung melalui File Manager panel hosting.
3. **Document Root `public/`**:
   - Arahkan document root subdomain gratis ke folder `public/`.
   - Jika panel hosting gratis mengunci document root ke `htdocs/` atau `public_html/` dan tidak mengizinkan mengubah ke `public/`, jangan memindahkan `.env` atau `app/` ke folder publik; gunakan hosting/VPS/PaaS yang mendukung pengaturan document root ke `public/` demi keamanan.

---

## 6. Pengamanan Tambahan

- **HTTPS**: Aktifkan sertifikat SSL (Let's Encrypt / SSL panel hosting) dan paksa pengalihan HTTP &rarr; HTTPS agar `SESSION_SECURE_COOKIE=true` bekerja.
- **Proteksi `.env` dan file sensitif**: Pastikan web server memblokir akses ke file dot (`.env`, `.git`, `.htaccess`) dan direktori di luar `public/`.
- **Backup berkala**: Jadwalkan backup otomatis database MySQL sebelum setiap pembaruan aplikasi.

---

## 7. Checklist Sebelum Upload ke Hosting

- [ ] Hosting mendukung **PHP 8.3+**, MySQL, dan `mod_rewrite`.
- [ ] `APP_ENV=production` dan `APP_DEBUG=false`.
- [ ] `APP_KEY` unik sudah terisi.
- [ ] `npm run build` berhasil dan `public/build/manifest.json` tersedia.
- [ ] `composer install --no-dev --optimize-autoloader` selesai tanpa error.
- [ ] Document root domain/subdomain menunjuk ke `/.../sipinjam-lab/public`.
- [ ] `storage/` dan `bootstrap/cache/` memiliki izin tulis.
- [ ] Database produksi kosong/siap dan `php artisan migrate --force` dijalankan.
- [ ] SSL/HTTPS aktif dan `SESSION_SECURE_COOKIE=true` diuji pada login/logout.
- [ ] File `.env` lokal, `*.backup-*`, `storage/app/backups-*`, dan `audit_script.py` **tidak** diunggah ke GitHub maupun server produksi.
