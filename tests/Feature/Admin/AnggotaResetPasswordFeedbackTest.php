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
}
