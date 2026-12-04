<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Anggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnggotaResetPasswordFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Anggota $anggota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'username' => 'admin_reset_feedback',
            'password' => Hash::make('Password123!'),
            'nama' => 'Admin Penguji',
        ]);

        $this->anggota = Anggota::create([
            'id_admin' => $this->admin->id_admin,
            'nrp' => '80010102',
            'nama' => 'Personel Penguji',
            'email' => 'reset-feedback@example.test',
            'password' => Hash::make('Password123!'),
            'jabatan' => 'Bintara',
            'unit_kerja' => 'Bidtik',
            'status' => 'aktif',
        ]);
    }

    public function test_invalid_reset_password_reopens_target_modal_without_flashing_password(): void
    {
        Http::fake();

        $response = $this->actingAs($this->admin, 'admin')
            ->from(route('admin.anggota.index'))
            ->followingRedirects()
            ->put(route('admin.anggota.reset_password', $this->anggota->id_anggota), [
                'password' => 'short',
                'reset_password_anggota_id' => (string) $this->anggota->id_anggota,
            ]);

        $response->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('invalid-feedback d-block', false)
            ->assertSee('resetPasswordAnggotaId = "'.$this->anggota->id_anggota.'"', false)
            ->assertDontSee('value="short"', false);
    }

    public function test_member_actions_render_distinct_semantic_color_classes(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.anggota.index'));

        $response->assertOk()
            ->assertSee('np-btn-action-detail', false)
            ->assertSee('np-btn-action-edit', false)
            ->assertSee('np-btn-action-reset', false)
            ->assertSee('np-btn-danger', false);
    }

    public function test_member_filters_stack_on_mobile_and_remain_inline_on_desktop(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.anggota.index'));

        $response->assertOk()
            ->assertSee('col-12 col-md-3', false)
            ->assertSee('col-12 col-md-4 d-grid gap-2 d-md-flex', false);
    }
}
