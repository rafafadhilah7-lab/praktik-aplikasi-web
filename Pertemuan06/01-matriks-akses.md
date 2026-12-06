# 01 - Matriks Akses SIPINJAM-LAB

Modul Job 6 memakai contoh peminjaman ruang dengan peran Admin dan Peminjam. Proyek ini mengadaptasinya menjadi
tiga peran (**Admin**, **Laboran**, **Peminjam**) karena objeknya alat laboratorium.
Matriks di bawah sudah dicocokkan dengan `routes/web.php`, `RoleMiddleware`, `PeminjamanPolicy`, dan menu sidebar
(`php artisan route:list -v`, 6 Desember 2026).

## Matriks

| Fitur | Tamu | Peminjam | Laboran | Admin |
|---|---|---|---|---|
| Melihat katalog dan detail alat (`/alat`, `/alat/hasil`, `/alat/{id}`) | Ya | Ya | Ya | Ya |
| Registrasi akun baru (peran otomatis Peminjam) | Ya | - | - | - |
| Login dan logout | Ya | Ya | Ya | Ya |
| Dashboard sesuai peran | Tidak (diarahkan login) | Ya | Ya | Ya |
| Mengajukan peminjaman (`/alat/{id}/pinjam`) | Tidak | Ya | Tidak | Tidak |
| Riwayat peminjaman | Tidak | Hanya milik sendiri | Semua data | Semua data |
| Ubah / batalkan pengajuan | Tidak | Milik sendiri, hanya saat status menunggu | Sesuai policy | Ya (policy: admin) |
| Melihat seluruh peminjaman (`/peminjaman`) | Tidak | Tidak | Ya | Ya |
| Setujui / tolak pengajuan | Tidak | Tidak | Ya | Ya |
| Serah terima / pengembalian alat | Tidak | Tidak | Ya | Ya |
| CRUD data alat dan stok (`/admin/alat`) | Tidak | Tidak | **Ya** | Ya |
| Kelola akun dan peran (`/admin/users`) | Tidak | Tidak | Tidak | Ya |
| Dashboard Admin (`/admin/dashboard`) | Tidak | Tidak | Tidak | Ya |
| Laporan dan aktivitas (`/laporan`, `/aktivitas`) | Tidak | Tidak | Ya | Ya |
| Profil dan notifikasi sendiri | Tidak | Ya | Ya | Ya |

## Keputusan kelompok

- Laboran **boleh** mengelola alat (tambah, ubah, hapus), tetapi **tidak** boleh mengelola akun pengguna.
- Pengajuan peminjaman hanya untuk peran Peminjam. (Draf awal menyebut Admin/Laboran boleh mengajukan untuk uji;
  implementasi akhir membatasinya ke Peminjam agar konsisten dengan test yang ada.)

## Lapisan otorisasi

| Lapisan | Pertanyaan yang dijawab | Implementasi |
|---|---|---|
| Autentikasi | Siapa pengguna ini? | Login, sesi, logout (`AuthController`, middleware `auth`/`guest`) |
| Otorisasi peran | Bolehkah peran ini masuk ke area ini? | `RoleMiddleware` (alias `role`), mis. `role:admin,laboran` |
| Otorisasi data | Bolehkah pengguna ini mengubah record ini? | `PeminjamanPolicy` (pemilik berdasarkan `user_id`, status menunggu) |

Menyembunyikan tombol bukan keamanan. Middleware dan policy tetap menolak permintaan lewat URL langsung
(respons **403 Forbidden** untuk peran yang salah, pengalihan ke `/login` untuk tamu).
`user_id` pengajuan selalu diambil dari akun yang sedang login, bukan dari input formulir.
