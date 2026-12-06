# Pertemuan 06 - Autentikasi, Otorisasi, dan Hak Akses (SIPINJAM-LAB)

Proyek: **SIPINJAM-LAB** (Laravel 13.35.0), sistem peminjaman alat laboratorium dengan tiga peran:
Admin, Laboran, dan Peminjam.

- Kode aplikasi lengkap: folder `sipinjam-lab/` pada repository ini (branch `feature/ui-navy`).
- Demo online (paket Free alwaysdata): https://sipinjam-lab-iqbal.alwaysdata.net
- Panduan instalasi dan deployment: `sipinjam-lab/docs/PANDUAN_SIPINJAM_LAB.pdf`

## Struktur pengumpulan

```
Pertemuan06/
|-- 01-matriks-akses.md        matriks peran x fitur, dicocokkan dengan route/policy
|-- 02-auth-breeze/            autentikasi (registrasi, login, logout, pembatasan login)
|-- 03-role-migration-seeder/  kolom role, migration, seeder akun uji
|-- 04-middleware-route/       RoleMiddleware, alias role, pengelompokan route
|-- 05-policy-approval/        PeminjamanPolicy dan alur persetujuan peminjaman
|-- 06-test-checklist.md       22 skenario + bukti
|-- 07-screenshots.pdf         tangkapan layar bukti pengujian
`-- README.md
```

> Catatan: nama folder `02-auth-breeze` mengikuti struktur tugas. Autentikasi proyek ini ditulis sendiri
> (`AuthController`), bukan paket Breeze. Rinciannya ada di bagian "Autentikasi" di bawah.

## Ringkasan implementasi

### Autentikasi (02)
Registrasi memaksa peran `peminjam` di sisi server (input peran dari formulir diabaikan). Login dibatasi
3 kali gagal dengan blokir 15 menit (rate limiter). Logout mengakhiri sesi.

### Peran, migration, seeder (03)
Migration `add_role_and_nim_to_users_table` menambah kolom `role` dan `nim`. `UserSeeder` membuat akun uji
**hanya untuk lingkungan lokal**; seeder pengguna tidak dijalankan di server publik.

### Middleware dan route (04)
`RoleMiddleware` (alias `role`) menolak peran yang salah dengan 403. Route dikelompokkan:
`role:peminjam`, `role:laboran,admin` (transaksi), `role:admin,laboran` (CRUD alat), dan `role:admin`
(pengguna dan dashboard admin).

### Policy dan persetujuan (05)
`PeminjamanPolicy`: pemilik ditentukan dari `user_id` (bukan NIM); Peminjam hanya dapat mengubah atau
membatalkan pengajuan miliknya saat status menunggu; hanya petugas yang dapat menyetujui, menolak,
menyerahkan, dan menerima pengembalian.

## Menjalankan dan menguji

```bash
cd sipinjam-lab
cp .env.example .env
composer install
php artisan key:generate
npm install && npm run build      # build lebih dulu agar test dapat merender tampilan
php artisan migrate               # jangan memakai migrate:fresh pada database berisi data
php artisan db:seed               # hanya lokal
php artisan test                  # 25 test lulus
```

Akun uji lokal dibuat oleh seeder dan tidak boleh dipakai di server publik.

## Refleksi individu

> **Diisi oleh masing-masing anggota.** Jawaban pertanyaan 5 dan 6 harus berdasarkan pengalaman nyata.

**1. Apa perbedaan autentikasi dan otorisasi?**
Autentikasi memverifikasi identitas pengguna melalui login. Otorisasi menentukan tindakan yang boleh dilakukan
berdasarkan peran dan kepemilikan data.

**2. Mengapa menyembunyikan tombol saja tidak cukup?**
Pengguna masih dapat membuka URL atau mengirim permintaan langsung. Pembatasan harus diterapkan di middleware,
controller, dan policy.

**3. Kapan memakai middleware dan kapan memakai policy?**
Middleware membatasi area atau route berdasarkan status login atau peran. Policy membatasi tindakan terhadap
record tertentu berdasarkan pemilik, status, dan peran.

**4. Mengapa `user_id` diambil dari pengguna yang login?**
Agar pengguna tidak dapat mengirim `user_id` orang lain dan mengambil alih kepemilikan pengajuan.

**5. Masalah saat memasang autentikasi pada proyek berjalan dan solusinya?**
ISI SENDIRI: tulis file/route yang benar-benar terdampak dan perbaikannya.

**6. Apa kontribusi Anda dan bukti commit?**
ISI SENDIRI: nama, tugas, file/fitur, dan hash commit milik Anda yang sebenarnya.
(Contoh commit yang sudah ada di branch: `003be85` - izin Laboran untuk kelola alat dan test akses.)

| Nama | Tugas | Bukti commit |
|---|---|---|
| ISI | ISI | ISI |
