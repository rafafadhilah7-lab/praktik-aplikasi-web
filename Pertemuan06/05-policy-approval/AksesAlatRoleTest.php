<?php

namespace Tests\Feature;

use App\Models\Alat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AksesAlatRoleTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Uji',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function buatAlat(string $kode = 'ALT-LBR'): Alat
    {
        return Alat::create([
            'kode' => $kode,
            'nama' => 'Alat Milik Uji',
            'kategori' => 'Fisika',
            'stok' => 5,
            'lokasi' => 'Lab Fisika',
            'deskripsi' => 'Alat untuk pengujian hak akses.',
        ]);
    }

    /**
     * Skenario 20: Laboran dapat menambah, mengubah, dan menghapus alat.
     */
    public function test_laboran_dapat_crud_alat(): void
    {
        $laboran = $this->buatUser(User::ROLE_LABORAN, 'laboran.alat@sipinjam.lab');
        $this->actingAs($laboran);

        $this->get(route('admin.alat.index'))->assertOk();
        $this->get(route('admin.alat.create'))->assertOk();

        // Tambah
        $this->post(route('admin.alat.store'), [
            'kode' => 'ALT-LBR',
            'nama' => 'Alat Laboran',
            'kategori' => 'Kimia',
            'stok' => 8,
            'lokasi' => 'Lab Kimia',
            'deskripsi' => 'Ditambahkan oleh laboran.',
        ])->assertRedirect(route('admin.alat.index'));
        $this->assertDatabaseHas('alat', ['kode' => 'ALT-LBR', 'nama' => 'Alat Laboran']);

        $alat = Alat::where('kode', 'ALT-LBR')->firstOrFail();

        // Edit
        $this->get(route('admin.alat.edit', $alat->id))->assertOk();
        $this->put(route('admin.alat.update', $alat->id), [
            'kode' => 'ALT-LBR',
            'nama' => 'Alat Laboran Diperbarui',
            'kategori' => 'Kimia',
            'stok' => 9,
            'lokasi' => 'Lab Kimia',
            'deskripsi' => 'Sudah diperbarui.',
        ])->assertRedirect(route('admin.alat.index'));
        $this->assertDatabaseHas('alat', ['id' => $alat->id, 'nama' => 'Alat Laboran Diperbarui', 'stok' => 9]);

        // Hapus (soft delete)
        $this->delete(route('admin.alat.destroy', $alat->id))
            ->assertRedirect(route('admin.alat.index'));
        $this->assertSoftDeleted('alat', ['id' => $alat->id]);
    }

    /**
     * Skenario 09: Laboran tidak dapat mengelola akun dan area khusus Admin.
     */
    public function test_laboran_ditolak_di_area_khusus_admin(): void
    {
        $laboran = $this->buatUser(User::ROLE_LABORAN, 'laboran.403@sipinjam.lab');
        $this->actingAs($laboran);

        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.users.create'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    /**
     * Skenario 08: Peminjam tidak dapat mengakses pengelolaan alat.
     */
    public function test_peminjam_ditolak_di_pengelolaan_alat(): void
    {
        $peminjam = $this->buatUser(User::ROLE_PEMINJAM, 'peminjam.403@sipinjam.lab');
        $alat = $this->buatAlat('ALT-PMJ');
        $this->actingAs($peminjam);

        $this->get(route('admin.alat.index'))->assertForbidden();
        $this->get(route('admin.alat.create'))->assertForbidden();
        $this->get(route('admin.alat.edit', $alat->id))->assertForbidden();

        $this->post(route('admin.alat.store'), [
            'kode' => 'ALT-BARU',
            'nama' => 'Tidak Boleh',
            'kategori' => 'Fisika',
            'stok' => 1,
            'lokasi' => 'Lab',
        ])->assertForbidden();
        $this->assertDatabaseMissing('alat', ['kode' => 'ALT-BARU']);

        $this->put(route('admin.alat.update', $alat->id), [
            'kode' => 'ALT-PMJ',
            'nama' => 'Diubah Peminjam',
            'kategori' => 'Fisika',
            'stok' => 5,
            'lokasi' => 'Lab Fisika',
        ])->assertForbidden();
        $this->assertDatabaseMissing('alat', ['nama' => 'Diubah Peminjam']);

        $this->delete(route('admin.alat.destroy', $alat->id))->assertForbidden();
        $this->assertNotSoftDeleted('alat', ['id' => $alat->id]);
    }

    /**
     * Tamu diarahkan ke login saat membuka pengelolaan alat.
     */
    public function test_tamu_diarahkan_login_di_pengelolaan_alat(): void
    {
        $this->get(route('admin.alat.index'))->assertRedirect(route('login'));
    }

    /**
     * Skenario 22 (sebagian): menu mengikuti role.
     */
    public function test_menu_kelola_alat_hanya_untuk_petugas(): void
    {
        $laboran = $this->buatUser(User::ROLE_LABORAN, 'laboran.menu@sipinjam.lab');
        $this->actingAs($laboran)
            ->get(route('laboran.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.alat.index'))
            ->assertDontSee(route('admin.users.index'));

        $peminjam = $this->buatUser(User::ROLE_PEMINJAM, 'peminjam.menu@sipinjam.lab');
        $this->actingAs($peminjam)
            ->get(route('peminjam.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.alat.index'));
    }
}