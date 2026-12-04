<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Anggota;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PresensiStatCardFilterTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Anggota $anggota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'username' => 'admin_stat_cards',
            'password' => Hash::make('Password123!'),
            'nama' => 'Admin Penguji',
        ]);

        $this->anggota = Anggota::create([
            'id_admin' => $this->admin->id_admin,
            'nrp' => '80010103',
            'nama' => 'Personel Penguji',
            'email' => 'stat-cards@example.test',
            'password' => Hash::make('Password123!'),
            'jabatan' => 'Bintara',
            'unit_kerja' => 'Bidtik',
            'status' => 'aktif',
        ]);

        $this->createPresensi('08:15:00', 'masuk', 'tepat_waktu');
        $this->createPresensi('16:30:00', 'pulang', 'tepat_waktu');
        $this->createPresensi('08:45:00', 'masuk', 'terlambat', true);
    }

    public function test_stat_cards_link_to_filters_and_highlight_the_active_filter(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.presensi.index'));

        $response->assertOk()
            ->assertSee('class="np-stat-card np-stat-card-action is-selected"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="'.route('admin.presensi.index', ['jenis_presensi' => 'masuk']).'"', false)
            ->assertSee('href="'.route('admin.presensi.index', ['jenis_presensi' => 'pulang']).'"', false)
            ->assertSee('href="'.route('admin.presensi.index', ['status_kehadiran' => 'terlambat']).'"', false)
            ->assertSee('href="'.route('admin.presensi.index', ['status_anomali' => 'perlu_ditinjau']).'"', false);
    }

    public function test_selecting_masuk_filters_the_table_and_keeps_card_selected(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.presensi.index', ['jenis_presensi' => 'masuk']));

        $response->assertOk()
            ->assertSee('class="np-stat-card np-stat-card-action is-selected"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('08:15:00')
            ->assertSee('08:45:00')
            ->assertDontSee('16:30:00');
    }

    private function createPresensi(string $waktu, string $jenis, string $status, bool $anomali = false): void
    {
        Presensi::create([
            'id_anggota' => $this->anggota->id_anggota,
            'tanggal' => Carbon::today()->toDateString(),
            'waktu' => $waktu,
            'jenis_presensi' => $jenis,
            'foto_selfie' => 'selfie.jpg',
            'tanda_tangan' => '',
            'latitude' => -3.3194000,
            'longitude' => 114.5905000,
            'status_kehadiran' => $status,
            'flag_anomali' => $anomali,
        ]);
    }
}
