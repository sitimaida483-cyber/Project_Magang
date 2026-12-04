<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PetaPopupSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_uses_configured_office_name_and_escapes_it_before_popup_rendering(): void
    {
        $admin = Admin::create([
            'username' => 'admin_peta_safety',
            'password' => Hash::make('Password123!'),
            'nama' => 'Admin Penguji',
        ]);

        Pengaturan::create([
            'id_admin' => $admin->id_admin,
            'nama_lokasi' => '<img src=x onerror=alert(1)>',
            'latitude' => -3.3194000,
            'longitude' => 114.5905000,
            'radius_meter' => 100,
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'jam_keluar' => '17:00:00',
            'toleransi_menit' => 15,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.peta.index'));

        $response->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('escapeHtml(namaKantor)', false)
            ->assertSee('escapeHtml(p.nama)', false);
    }

    public function test_map_stat_cards_are_buttons_with_an_active_default_filter(): void
    {
        $admin = Admin::create([
            'username' => 'admin_peta_cards',
            'password' => Hash::make('Password123!'),
            'nama' => 'Admin Penguji',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.peta.index'));

        $response->assertOk()
            ->assertSee('data-map-filter="all" aria-pressed="true"', false)
            ->assertSee('data-map-filter="on-time" aria-pressed="false"', false)
            ->assertSee('data-map-filter="late" aria-pressed="false"', false)
            ->assertSee('data-map-filter="pulang" aria-pressed="false"', false)
            ->assertSee('statCards.forEach(card =>', false)
            ->assertSee('applyMapFilter(card.dataset.mapFilter)', false);
    }
}
