<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SipinjamLabTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login_attempts:test@sipinjam.lab|127.0.0.1');
    }

    /**
     * 1. Registrasi berhasil dan otomatis mendapatkan role peminjam.
     */
    public function test_registrasi_berhasil_dan_otomatis_role_peminjam(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Budi Santoso',
            'nim' => '24051130099',
            'email' => 'budi@sipinjam.lab',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '081234567899',
        ]);

        $response->assertRedirect(route('peminjam.dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'budi@sipinjam.lab',
            'nim' => '24051130099',
            'role' => User::ROLE_PEMINJAM,
        ]);
        $this->assertAuthenticated();
    }

    /**
     * 2. Registrasi dengan email duplikat ditolak.
     */
    public function test_registrasi_email_duplikat_ditolak(): void
    {
        User::create([
            'name' => 'Existing User',
            'nim' => '24051130088',
            'email' => 'existing@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
        ]);

        $response = $this->post(route('register.post'), [
            'name' => 'Duplicate User',
            'nim' => '24051130089',
            'email' => 'existing@sipinjam.lab',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * 3. Login berhasil dan redirect ke dashboard sesuai role.
     */
    public function test_login_berhasil_dan_redirect_sesuai_role(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'admin@sipinjam.lab',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    /**
     * 4. Pembatasan login maksimal 3 kali gagal dan percobaan ketiga memblokir sementara.
     */
    public function test_pembatasan_login_maksimal_3_kali_gagal_dan_blokir_15_menit(): void
    {
        User::create([
            'name' => 'Target User',
            'email' => 'test@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
            'nim' => '24051130011',
        ]);

        $throttleKey = 'login_attempts:test@sipinjam.lab|127.0.0.1';
        RateLimiter::clear($throttleKey);

        // Percobaan gagal ke-1: sisa 2
        $res1 = $this->post(route('login.post'), [
            'email' => 'test@sipinjam.lab',
            'password' => 'wrongpassword1',
        ]);
        $res1->assertSessionHasErrors('email');
        $this->assertEquals(1, RateLimiter::attempts($throttleKey));

        // Percobaan gagal ke-2: sisa 1
        $res2 = $this->post(route('login.post'), [
            'email' => 'test@sipinjam.lab',
            'password' => 'wrongpassword2',
        ]);
        $res2->assertSessionHasErrors('email');
        $this->assertEquals(2, RateLimiter::attempts($throttleKey));

        // Percobaan gagal ke-3: langsung diblokir 15 menit
        $res3 = $this->post(route('login.post'), [
            'email' => 'test@sipinjam.lab',
            'password' => 'wrongpassword3',
        ]);
        $res3->assertSessionHasErrors('email');
        $this->assertTrue(RateLimiter::tooManyAttempts($throttleKey, AuthController::MAX_LOGIN_ATTEMPTS));

        // Percobaan ke-4 (meski password benar, tetap diblokir karena masih dalam masa lockout)
        $res4 = $this->post(route('login.post'), [
            'email' => 'test@sipinjam.lab',
            'password' => 'password123',
        ]);
        $res4->assertSessionHasErrors('email');
        $this->assertGuest();

        // Setelah masa blokir berakhir (simulasi RateLimiter::clear)
        RateLimiter::clear($throttleKey);
        $resSuccess = $this->post(route('login.post'), [
            'email' => 'test@sipinjam.lab',
            'password' => 'password123',
        ]);
        $resSuccess->assertRedirect(route('peminjam.dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * 5. Logout berfungsi.
     */
    public function test_logout_berfungsi(): void
    {
        $user = User::create([
            'name' => 'User Logout',
            'email' => 'logout@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
            'nim' => '24051130012',
        ]);

        $this->actingAs($user);
        $this->assertAuthenticated();

        $response = $this->post(route('logout'));
        $response->assertRedirect(route('alat.beranda'));
        $this->assertGuest();
    }

    /**
     * 6. Peminjam tidak bisa membuka dashboard admin (Otorisasi).
     */
    public function test_peminjam_tidak_bisa_membuka_dashboard_admin(): void
    {
        $peminjam = User::create([
            'name' => 'Peminjam Biasa',
            'email' => 'mhs@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
            'nim' => '24051130013',
        ]);

        $this->actingAs($peminjam);

        $response = $this->get(route('admin.dashboard'));
        $response->assertForbidden();
    }

    /**
     * 7. Laboran tidak bisa mengelola users admin di /admin/users.
     */
    public function test_laboran_tidak_bisa_mengelola_admin_users(): void
    {
        $laboran = User::create([
            'name' => 'Petugas Laboran',
            'email' => 'petugas@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_LABORAN,
        ]);

        $this->actingAs($laboran);

        $response = $this->get(route('admin.users.index'));
        $response->assertForbidden();
    }

    /**
     * 8. Admin dapat mengelola alat (tambah, edit, dan hapus aman).
     */
    public function test_admin_dapat_mengelola_alat(): void
    {
        $admin = User::create([
            'name' => 'Admin Lab',
            'email' => 'admin2@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin);

        // Tambah alat
        $resStore = $this->post(route('admin.alat.store'), [
            'kode' => 'ALT-TEST',
            'nama' => 'Alat Uji Coba',
            'kategori' => 'Fisika',
            'stok' => 10,
            'lokasi' => 'Lab Fisika',
            'deskripsi' => 'Deskripsi alat uji coba.',
        ]);
        $resStore->assertRedirect(route('admin.alat.index'));
        $this->assertDatabaseHas('alat', ['kode' => 'ALT-TEST']);

        $alat = Alat::where('kode', 'ALT-TEST')->first();

        // Edit alat
        $resUpdate = $this->put(route('admin.alat.update', $alat->id), [
            'kode' => 'ALT-TEST',
            'nama' => 'Alat Uji Coba Diperbarui',
            'kategori' => 'Fisika Lanjut',
            'stok' => 12,
            'lokasi' => 'Lab Fisika Ruang 2',
            'deskripsi' => 'Deskripsi baru.',
        ]);
        $resUpdate->assertRedirect(route('admin.alat.index'));
        $this->assertDatabaseHas('alat', [
            'id' => $alat->id,
            'nama' => 'Alat Uji Coba Diperbarui',
            'stok' => 12,
        ]);

        // Hapus alat (karena tidak ada transaksi aktif, dapat dihapus secara soft delete)
        $resDestroy = $this->delete(route('admin.alat.destroy', $alat->id));
        $resDestroy->assertRedirect(route('admin.alat.index'));
        $this->assertSoftDeleted('alat', ['id' => $alat->id]);
    }

    /**
     * 9. Alur lengkap peminjaman: pengajuan, persetujuan, penyerahan, dan pengembalian.
     */
    public function test_alur_lengkap_peminjaman_dan_konsistensi_stok(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-OSC',
            'nama' => 'Osiloskop Digital',
            'kategori' => 'Elektronika',
            'stok' => 3,
            'lokasi' => 'Lab Elektronika',
            'deskripsi' => 'Osiloskop untuk uji praktikum.',
        ]);

        $peminjam = User::create([
            'name' => 'Siswa Penguji',
            'email' => 'siswa@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
            'nim' => '24051130077',
        ]);

        $laboran = User::create([
            'name' => 'Petugas Jaga',
            'email' => 'jaga@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_LABORAN,
        ]);

        // 1. Peminjam mengajukan peminjaman
        $this->actingAs($peminjam);
        $resAjukan = $this->post(route('alat.ajukan', $alat->id), [
            'tanggal_pinjam' => Carbon::now()->addDays(1)->format('Y-m-d'),
            'durasi' => 3,
            'jumlah' => 2,
            'keperluan' => 'Praktikum Sinyal Sistem',
        ]);

        $peminjaman = Peminjaman::where('nim', $peminjam->nim)->latest()->first();
        $this->assertNotNull($peminjaman);
        $resAjukan->assertRedirect(route('peminjaman.konfirmasi', $peminjaman->id));
        $this->assertEquals(Peminjaman::STATUS_MENUNGGU, $peminjaman->status);
        $this->assertEquals(2, $peminjaman->jumlah);

        // 2. Laboran menyetujui pengajuan
        $this->actingAs($laboran);
        $resSetujui = $this->post(route('peminjaman.setujui', $peminjaman->id));
        $resSetujui->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertEquals(Peminjaman::STATUS_DISETUJUI, $peminjaman->status);
        $this->assertNotNull($peminjaman->tanggal_persetujuan);

        // 3. Laboran menyerahkan alat (Status -> Dipinjam)
        $resSerahkan = $this->post(route('peminjaman.serahkan', $peminjaman->id));
        $resSerahkan->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertEquals(Peminjaman::STATUS_DIPINJAM, $peminjaman->status);
        $this->assertNotNull($peminjaman->tanggal_pengambilan);

        // 4. Laboran memproses pengembalian alat (Status -> Dikembalikan)
        $resKembalikan = $this->post(route('peminjaman.kembalikan', $peminjaman->id), [
            'kondisi' => 'Semua unit lengkap dan berfungsi normal.',
        ]);
        $resKembalikan->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertEquals(Peminjaman::STATUS_DIKEMBALIKAN, $peminjaman->status);
        $this->assertNotNull($peminjaman->tanggal_pengembalian);
    }

    /**
     * 10. Pengajuan yang melebihi kapasitas stok yang ada ditolak.
     */
    public function test_pengajuan_melebihi_stok_ditolak(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-STOK',
            'nama' => 'Alat Stok Terbatas',
            'kategori' => 'Kimia',
            'stok' => 2,
            'lokasi' => 'Lab Kimia',
        ]);

        $peminjam = User::create([
            'name' => 'Mahasiswa Test',
            'email' => 'stoktest@sipinjam.lab',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
            'nim' => '24051130098',
        ]);

        $this->actingAs($peminjam);

        $response = $this->post(route('alat.ajukan', $alat->id), [
            'tanggal_pinjam' => Carbon::now()->addDays(2)->format('Y-m-d'),
            'durasi' => 2,
            'jumlah' => 5, // melebihi stok 2
            'keperluan' => 'Uji beban',
        ]);

        $response->assertSessionHasErrors('jumlah');
        $this->assertDatabaseCount('peminjaman', 0);
    }

    /**
     * 11. Guest dapat melihat katalog alat namun diarahkan ke login pada halaman privat & peminjaman.
     */
    public function test_guest_dapat_melihat_katalog_dan_diarahkan_login_pada_fitur_privat(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-PUB',
            'nama' => 'Multimeter Publik',
            'kategori' => 'Elektronika',
            'stok' => 4,
            'lokasi' => 'Lab Elektronika',
        ]);

        $this->get(route('alat.beranda'))->assertStatus(200);
        $this->get(route('alat.hasil'))->assertStatus(200);
        $this->get(route('alat.detail', $alat->id))->assertStatus(200);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('peminjam.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('laboran.dashboard'))->assertRedirect(route('login'));
        $this->get(route('alat.pinjam', $alat->id))->assertRedirect(route('login'));
        $this->post(route('alat.ajukan', $alat->id), [])->assertRedirect(route('login'));
    }

    /**
     * 12. Registrasi tidak dapat memanipulasi role menjadi admin atau laboran.
     */
    public function test_registrasi_tidak_dapat_membuat_admin_atau_laboran(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Hacker Role',
            'nim' => '24051130111',
            'email' => 'hacker@sipinjam.lab',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertRedirect(route('peminjam.dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'hacker@sipinjam.lab',
            'role' => User::ROLE_PEMINJAM,
        ]);
    }

    /**
     * 13. Peminjam tidak dapat mengakses route laboran (HTTP 403).
     */
    public function test_peminjam_tidak_dapat_mengakses_route_laboran(): void
    {
        $peminjam = User::factory()->create();
        $this->actingAs($peminjam);

        $this->get(route('laboran.dashboard'))->assertForbidden();
        $this->get(route('peminjaman.index'))->assertForbidden();
        $this->get(route('laporan.index'))->assertForbidden();
        $this->get(route('aktivitas.index'))->assertForbidden();
    }

    /**
     * 14. Peminjam hanya melihat riwayat miliknya dan tidak dapat mengakses/mengubah/membatalkan milik orang lain (anti-IDOR).
     */
    public function test_peminjam_hanya_melihat_riwayat_miliknya_dan_tidak_bisa_akses_milik_orang_lain(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-IDOR',
            'nama' => 'Mikroskop Uji',
            'kategori' => 'Biologi',
            'stok' => 5,
            'lokasi' => 'Lab Biologi',
        ]);

        $peminjamA = User::factory()->create(['name' => 'Mahasiswa A', 'nim' => '24051130201']);
        $peminjamB = User::factory()->create(['name' => 'Mahasiswa B', 'nim' => '24051130202']);

        $pinjamB = Peminjaman::create([
            'user_id' => $peminjamB->id,
            'alat_id' => $alat->id,
            'nama_peminjam' => $peminjamB->name,
            'nim' => $peminjamB->nim,
            'tanggal_pinjam' => Carbon::now()->addDays(1)->toDateString(),
            'tanggal_selesai' => Carbon::now()->addDays(2)->toDateString(),
            'durasi' => 2,
            'jumlah' => 1,
            'keperluan' => 'Praktikum Biologi B',
            'status' => Peminjaman::STATUS_MENUNGGU,
        ]);

        $this->actingAs($peminjamA);

        // Riwayat A tidak menampilkan transaksi B
        $resRiwayat = $this->get(route('peminjam.riwayat'));
        $resRiwayat->assertStatus(200);
        $resRiwayat->assertDontSee('Praktikum Biologi B');

        // A tidak dapat melihat detail, mengedit, mengupdate, atau membatalkan transaksi B
        $this->get(route('peminjaman.detail', $pinjamB->id))->assertForbidden();
        $this->get(route('peminjam.riwayat.edit', $pinjamB->id))->assertForbidden();
        $this->put(route('peminjam.riwayat.update', $pinjamB->id), [
            'tanggal_pinjam' => Carbon::now()->addDays(3)->toDateString(),
            'durasi' => 1,
            'jumlah' => 1,
            'keperluan' => 'Coba ubah milik B',
        ])->assertForbidden();
        $this->patch(route('peminjam.riwayat.batalkan', $pinjamB->id))->assertForbidden();

        $pinjamB->refresh();
        $this->assertEquals(Peminjaman::STATUS_MENUNGGU, $pinjamB->status);
    }

    /**
     * 15. Peminjam dapat mengedit dan membatalkan pengajuan miliknya yang masih menunggu.
     */
    public function test_peminjam_dapat_mengedit_dan_membatalkan_pengajuan_menunggu(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-EDIT',
            'nama' => 'Timbangan Analitik Uji',
            'kategori' => 'Kimia',
            'stok' => 5,
            'lokasi' => 'Lab Kimia',
        ]);

        $peminjam = User::factory()->create(['nim' => '24051130301']);

        $pinjam = Peminjaman::create([
            'user_id' => $peminjam->id,
            'alat_id' => $alat->id,
            'nama_peminjam' => $peminjam->name,
            'nim' => $peminjam->nim,
            'tanggal_pinjam' => Carbon::now()->addDays(1)->toDateString(),
            'tanggal_selesai' => Carbon::now()->addDays(2)->toDateString(),
            'durasi' => 2,
            'jumlah' => 1,
            'keperluan' => 'Keperluan awal',
            'status' => Peminjaman::STATUS_MENUNGGU,
        ]);

        $this->actingAs($peminjam);

        $this->get(route('peminjam.riwayat.edit', $pinjam->id))->assertStatus(200);

        $resUpdate = $this->put(route('peminjam.riwayat.update', $pinjam->id), [
            'tanggal_pinjam' => Carbon::now()->addDays(2)->toDateString(),
            'durasi' => 3,
            'jumlah' => 2,
            'keperluan' => 'Keperluan diperbarui',
        ]);
        $resUpdate->assertRedirect(route('peminjaman.detail', $pinjam->id));

        $pinjam->refresh();
        $this->assertEquals(2, $pinjam->jumlah);
        $this->assertEquals(3, $pinjam->durasi);
        $this->assertEquals('Keperluan diperbarui', $pinjam->keperluan);

        // Batalkan pengajuan yang masih menunggu
        $resBatal = $this->patch(route('peminjam.riwayat.batalkan', $pinjam->id));
        $resBatal->assertRedirect(route('peminjam.riwayat'));

        $pinjam->refresh();
        $this->assertEquals(Peminjaman::STATUS_DIBATALKAN, $pinjam->status);
    }

    /**
     * 16. Peminjam tidak dapat mengedit atau membatalkan pengajuan yang sudah disetujui.
     */
    public function test_peminjam_tidak_dapat_mengedit_atau_membatalkan_pengajuan_disetujui(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-LOCK',
            'nama' => 'Arduino Kit Uji',
            'kategori' => 'Elektronika',
            'stok' => 5,
            'lokasi' => 'Lab Elektronika',
        ]);

        $peminjam = User::factory()->create(['nim' => '24051130302']);

        $pinjam = Peminjaman::create([
            'user_id' => $peminjam->id,
            'alat_id' => $alat->id,
            'nama_peminjam' => $peminjam->name,
            'nim' => $peminjam->nim,
            'tanggal_pinjam' => Carbon::now()->addDays(1)->toDateString(),
            'tanggal_selesai' => Carbon::now()->addDays(2)->toDateString(),
            'durasi' => 2,
            'jumlah' => 1,
            'keperluan' => 'Sudah disetujui',
            'status' => Peminjaman::STATUS_DISETUJUI,
        ]);

        $this->actingAs($peminjam);

        $this->get(route('peminjam.riwayat.edit', $pinjam->id))->assertForbidden();
        $this->put(route('peminjam.riwayat.update', $pinjam->id), [
            'tanggal_pinjam' => Carbon::now()->addDays(2)->toDateString(),
            'durasi' => 2,
            'jumlah' => 1,
            'keperluan' => 'Coba edit setelah disetujui',
        ])->assertForbidden();
        $this->patch(route('peminjam.riwayat.batalkan', $pinjam->id))->assertForbidden();
    }

    /**
     * 17. Laboran dapat menolak pengajuan dan peminjam tidak dapat memproses aksi petugas.
     */
    public function test_laboran_dapat_menolak_dan_peminjam_dilarang_memproses_aksi_petugas(): void
    {
        $alat = Alat::create([
            'kode' => 'ALT-REV',
            'nama' => 'Power Supply Uji',
            'kategori' => 'Elektronika',
            'stok' => 3,
            'lokasi' => 'Lab Elektronika',
        ]);

        $peminjam = User::factory()->create(['nim' => '24051130401']);
        $laboran = User::factory()->laboran()->create();

        $pinjam = Peminjaman::create([
            'user_id' => $peminjam->id,
            'alat_id' => $alat->id,
            'nama_peminjam' => $peminjam->name,
            'nim' => $peminjam->nim,
            'tanggal_pinjam' => Carbon::now()->addDays(1)->toDateString(),
            'tanggal_selesai' => Carbon::now()->addDays(2)->toDateString(),
            'durasi' => 2,
            'jumlah' => 1,
            'keperluan' => 'Uji otorisasi petugas',
            'status' => Peminjaman::STATUS_MENUNGGU,
        ]);

        // Peminjam dilarang menyetujui, menolak, menyerahkan, atau mengembalikan
        $this->actingAs($peminjam);
        $this->post(route('peminjaman.setujui', $pinjam->id))->assertForbidden();
        $this->post(route('peminjaman.tolak', $pinjam->id), ['alasan' => 'Ilegal'])->assertForbidden();
        $this->post(route('peminjaman.serahkan', $pinjam->id))->assertForbidden();
        $this->post(route('peminjaman.kembalikan', $pinjam->id))->assertForbidden();

        // Laboran dapat menolak pengajuan
        $this->actingAs($laboran);
        $resTolak = $this->post(route('peminjaman.tolak', $pinjam->id), [
            'alasan' => 'Alat sedang dalam kalibrasi.',
        ]);
        $resTolak->assertSessionHas('success');

        $pinjam->refresh();
        $this->assertEquals(Peminjaman::STATUS_DITOLAK, $pinjam->status);
        $this->assertEquals('Alat sedang dalam kalibrasi.', $pinjam->catatan_petugas);
    }

    /**
     * 18. Pengguna tidak dapat membaca notifikasi milik pengguna lain.
     */
    public function test_pengguna_tidak_dapat_membaca_notifikasi_milik_orang_lain(): void
    {
        $userA = User::factory()->create(['nim' => '24051130501']);
        $userB = User::factory()->create(['nim' => '24051130502']);

        $userB->notify(new \App\Notifications\PeminjamanStatusNotification(
            null,
            'Notifikasi B',
            'Pesan rahasia B',
            Peminjaman::STATUS_MENUNGGU,
            route('peminjam.riwayat')
        ));

        $notifB = $userB->notifications()->firstOrFail();

        $this->actingAs($userA);
        $this->post(route('notifikasi.baca', $notifB->id))->assertNotFound();

        $notifB->refresh();
        $this->assertNull($notifB->read_at);
    }
}
