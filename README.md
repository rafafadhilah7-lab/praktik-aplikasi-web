# Praktik Aplikasi Web

Repository ini berisi dokumentasi, latihan, tugas, dan hasil praktik mata kuliah **Praktik Aplikasi Web**. Setiap folder pertemuan menyimpan materi dan implementasi sesuai tahapan pembelajaran.

## Daftar Isi

- [Deskripsi Repository](#deskripsi-repository)
- [Struktur Repository](#struktur-repository)
- [Project SIPINJAM-LAB](#project-sipinjam-lab)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Menjalankan Project](#menjalankan-project)
- [Dokumentasi](#dokumentasi)

## Deskripsi Repository

Repository ini digunakan untuk menyimpan hasil pembelajaran dan pengembangan aplikasi web selama perkuliahan, mulai dari latihan dasar hingga pengembangan aplikasi berbasis web dengan autentikasi, pengelolaan data, dan pembagian hak akses pengguna.

## Struktur Repository

```text
praktik-aplikasi-web/
│
├── Panduan/
│   └── PANDUAN_SIPINJAM_LAB.pdf
│
├── Pertemuan02/
├── Pertemuan03/
├── Pertemuan04/
├── Pertemuan05/
├── Pertemuan06/
│
├── sipinjam-lab/
│   ├── app/
│   ├── database/
│   ├── public/
│   ├── resources/
│   ├── routes/
│   ├── tests/
│   ├── README.md
│   └── DEPLOYMENT.md
│
└── README.md
```

## Project SIPINJAM-LAB

**SIPINJAM-LAB** merupakan aplikasi berbasis web untuk pengelolaan peminjaman alat laboratorium.

Aplikasi ini membantu pengguna melihat katalog alat, mengajukan peminjaman, serta membantu petugas laboratorium mengelola proses peminjaman dan pengembalian.

### Website

🌐 **Website:** https://sipinjam-lab-iqbal.alwaysdata.net/alat

### Hak Akses Pengguna

| Role | Hak Akses |
|---|---|
| Admin | Mengelola administrasi dan data sistem |
| Laboran | Mengelola alat dan proses peminjaman |
| Peminjam | Melihat katalog dan mengajukan peminjaman |

### Fitur Utama

- Autentikasi dan registrasi pengguna.
- Pembagian hak akses berdasarkan role.
- Katalog dan pencarian alat laboratorium.
- Pengajuan dan pengelolaan peminjaman.
- Persetujuan dan penolakan pengajuan.
- Pengelolaan pengembalian alat.
- Notifikasi status peminjaman.
- Riwayat aktivitas.
- Dashboard dan laporan.

## Teknologi yang Digunakan

- PHP
- Laravel
- MySQL
- HTML
- CSS
- JavaScript
- Vite
- Git dan GitHub

## Menjalankan Project

Untuk menjalankan SIPINJAM-LAB secara lokal:

1. Clone repository:

   ```bash
   git clone https://github.com/rafafadhilah7-lab/praktik-aplikasi-web.git
   ```

2. Masuk ke folder aplikasi:

   ```bash
   cd praktik-aplikasi-web/sipinjam-lab
   ```

3. Install dependency PHP:

   ```bash
   composer install
   ```

4. Salin file konfigurasi:

   ```bash
   copy .env.example .env
   ```

5. Buat application key:

   ```bash
   php artisan key:generate
   ```

6. Sesuaikan konfigurasi database pada file `.env`.

7. Jalankan migrasi database pada database lokal yang sudah disiapkan:

   ```bash
   php artisan migrate
   ```

8. Install dependency frontend:

   ```bash
   npm install
   ```

9. Jalankan aplikasi:

   Terminal pertama:

   ```bash
   php artisan serve
   ```

   Terminal kedua:

   ```bash
   npm run dev
   ```

Buka alamat lokal yang ditampilkan oleh Laravel.

**Catatan:** Perintah migrasi di atas ditujukan untuk instalasi lokal baru. Jangan menjalankannya pada database hosting yang sudah berisi data tanpa memeriksa migrasi dan membuat backup terlebih dahulu.

## Dokumentasi

- Panduan aplikasi: `Panduan/PANDUAN_SIPINJAM_LAB.pdf`
- Dokumentasi Job 6: `Pertemuan06/README.md`
- Dokumentasi aplikasi: `sipinjam-lab/README.md`
- Panduan deployment: `sipinjam-lab/DEPLOYMENT.md`

---

**Mata Kuliah:** Praktik Aplikasi Web  
**Repository:** [rafafadhilah7-lab/praktik-aplikasi-web](https://github.com/rafafadhilah7-lab/praktik-aplikasi-web)