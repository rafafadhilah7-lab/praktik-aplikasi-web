# 06 - Test Checklist Job 6 (22 skenario)

Tanggal pengisian otomatis: 6 Desember 2026. Lingkungan: PHP 8.5, Laravel 13.35.0, PHPUnit memakai SQLite `:memory:`.
Hasil terakhir `php artisan test`: **25 test lulus** (20 test awal + 5 test akses alat oleh Laboran).

**Cara membaca kolom:**
- *Test otomatis* diisi dari nama test yang ada. Kolom ini menunjukkan test yang relevan, bukan jaminan bahwa
  seluruh detail skenario tercakup; periksa isi test bila perlu.
- *Bukti browser* dan *Tanggal uji* **diisi pelaksana** setelah benar-benar menguji di browser
  (lokal `http://127.0.0.1:8000` atau server `https://NAMA.alwaysdata.net`), lengkap dengan nama file screenshot.
- Jangan mengisi "Lulus" tanpa bukti.

| No | Skenario | Hasil yang diharapkan | Test otomatis | Bukti browser (URL + screenshot) | Tanggal uji | Status |
|---|---|---|---|---|---|---|
| 01 | Tamu melihat katalog alat | `/alat` dan `/alat/hasil` terbuka tanpa login | `guest dapat melihat katalog dan diarahkan login pada fitur privat` | `01-tamu-katalog.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 02 | Tamu tidak dapat membuka dashboard privat | Dialihkan ke `/login` | test yang sama (pengalihan fitur privat) | `02-tamu-dashboard-ke-login.png` - ISI | ISI | Perlu uji browser |
| 03 | Tamu tidak dapat mengajukan peminjaman | Dialihkan ke `/login` / ditolak | test yang sama (verifikasi isi) | `03-tamu-ajukan-ke-login.png` - ISI | ISI | Perlu uji browser |
| 04 | Registrasi akun baru | Akun tersimpan, peran Peminjam | `registrasi berhasil dan otomatis role peminjam` | `04-registrasi.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 05 | Registrasi tidak dapat membuat Admin/Laboran | Manipulasi input peran tidak menaikkan hak | `registrasi tidak dapat membuat admin atau laboran` | - | - | Otomatis lulus |
| 06 | Login salah dan pembatasan percobaan | Gagal ditolak; 3 kali gagal = blokir 15 menit | `pembatasan login maksimal 3 kali gagal dan blokir 15 menit` | `06-login-terkunci.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 07 | Peminjam tidak dapat mengakses route Admin | 403 | `peminjam tidak bisa membuka dashboard admin`; `peminjam ditolak di pengelolaan alat` | `07-peminjam-403-admin.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 08 | Peminjam tidak dapat mengakses route Laboran | 403 | `peminjam tidak dapat mengakses route laboran` | `08-peminjam-403-laboran.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 09 | Laboran tidak dapat mengelola akun Admin | 403 / tidak ada menu | `laboran tidak bisa mengelola admin users`; `laboran ditolak di area khusus admin` | `09-laboran-403-users.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 10 | Peminjam hanya melihat riwayat miliknya | Data akun lain tidak terlihat | `peminjam hanya melihat riwayat miliknya dan tidak bisa akses milik orang lain` | `10-peminjam-riwayat.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 11 | Peminjam tidak dapat membuka detail peminjaman orang lain | 403/404 sesuai policy | test yang sama (verifikasi isi) | `11-idor-detail.png` - ISI | ISI | Perlu uji browser |
| 12 | Peminjam tidak dapat mengedit peminjaman orang lain | 403 | test yang sama (verifikasi isi) | `12-idor-edit.png` - ISI | ISI | Perlu uji browser |
| 13 | Peminjam dapat mengedit pengajuan sendiri saat menunggu | Berhasil | `peminjam dapat mengedit dan membatalkan pengajuan menunggu` | `13-edit-menunggu.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 14 | Peminjam tidak dapat mengedit pengajuan yang disetujui | 403 | `peminjam tidak dapat mengedit atau membatalkan pengajuan disetujui` | `14-edit-disetujui-403.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 15 | Peminjam tidak dapat membatalkan pengajuan orang lain | 403 | (verifikasi isi test riwayat) | `15-idor-batal.png` - ISI | ISI | Perlu uji browser |
| 16 | Peminjam dapat membatalkan pengajuan sendiri saat menunggu | Dibatalkan; stok konsisten | `peminjam dapat mengedit dan membatalkan pengajuan menunggu` | `16-batal-menunggu.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 17 | Admin dapat mengelola alat dan pengguna | CRUD sesuai hak | `admin dapat mengelola alat` (pengguna: uji manual) | `17-admin-alat.png`, `17-admin-users.png` - ISI | ISI | Alat otomatis lulus; pengguna: ISI |
| 18 | Laboran dapat memproses peminjaman | Setujui/tolak/serah terima/kembalikan | `alur lengkap peminjaman dan konsistensi stok`; `laboran dapat menolak ...` | `18-laboran-proses.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 19 | Peminjam tidak dapat memproses status pengajuan | Tidak bisa setujui/tolak/serah/kembali | `laboran dapat menolak dan peminjam dilarang memproses aksi petugas` | `19-peminjam-proses-403.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 20 | Laboran dapat CRUD alat | Tambah/ubah/hapus aman (soft delete) | `laboran dapat crud alat` (AksesAlatRoleTest) | `20-laboran-crud-alat.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 21 | Logout mengakhiri sesi | Halaman privat meminta login lagi | `logout berfungsi` | `21-logout-back.png` - ISI | ISI | Otomatis lulus; browser: ISI |
| 22 | UI responsif dan menu sesuai peran | Tidak meluber; menu mengikuti peran | `menu kelola alat hanya untuk petugas` (sebagian) | `22-responsif-*.png` - ISI | ISI | Sebagian otomatis; browser: ISI |

## Tambahan: pengujian di server (alwaysdata)

| Pemeriksaan | Hasil | Bukti |
|---|---|---|
| `/up` menampilkan "Application up" | Berhasil (6 Desember 2026) | `S1-up.png` |
| HTTPS aktif | ISI | ISI |
| Login Admin, Laboran, Peminjam di server | ISI | ISI |
| Alur pengajuan sampai pengembalian di server | ISI | ISI |

## Catatan penamaan screenshot

Satu screenshot per skenario dengan **URL terlihat di address bar**, disimpan sebagai `NN-deskripsi-singkat.png`,
lalu digabung menjadi `07-screenshots.pdf`.
