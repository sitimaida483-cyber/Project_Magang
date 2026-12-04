<?php

namespace Tests\Feature\Anggota;

use App\Models\Admin;
use App\Models\Anggota;
use App\Models\PengajuanSurat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengajuanSuratInteraksiTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $anggota;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::create([
            'username' => 'admin_surat_interaksi',
            'password' => Hash::make('Password123!'),
            'nama' => 'Admin Penguji',
        ]);

        $this->anggota = Anggota::create([
            'id_admin' => $admin->id_admin,
            'nrp' => '80010101',
            'nama' => 'Personel Penguji',
            'email' => 'surat-interaksi@example.test',
            'password' => Hash::make('Password123!'),
            'jabatan' => 'Bintara',
            'unit_kerja' => 'Bidtik',
            'status' => 'aktif',
        ]);
    }

    public function test_all_surat_types_are_keyboard_accessible_and_initial_type_is_selected(): void
    {
        $response = $this->actingAs($this->anggota, 'anggota')
            ->get(route('anggota.surat.index'));

        $response->assertOk();

        foreach (PengajuanSurat::daftarJenisKeterangan() as $jenis => $nama) {
            $response->assertSee('data-jenis-keterangan="'.$jenis.'"', false);
            $response->assertSee('data-nama-kategori="'.$nama.'"', false);
        }

        $response->assertSee('<button type="button"', false);
        $response->assertSee('aria-pressed="true"', false);
        $response->assertSee('surat-category-button p-3 mb-0 h-100 text-decoration-none is-selected', false);
    }

    public function test_validation_error_preserves_selected_type_and_reopens_form(): void
    {
        $response = $this->actingAs($this->anggota, 'anggota')
            ->from(route('anggota.surat.index'))
            ->followingRedirects()
            ->post(route('anggota.surat.store'), [
                'jenis_keterangan' => 'wfh',
                'tanggal_mulai' => '2026-12-03',
                'tanggal_selesai' => '2026-12-03',
                'keterangan' => 'Tugas daring',
            ]);

        $response->assertOk();

        $response
            ->assertSee('value="wfh"', false)
            ->assertSee('data-jenis-keterangan="wfh"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('value="2026-12-03"', false)
            ->assertSee('const hasValidationErrors = true;', false);
    }
}
