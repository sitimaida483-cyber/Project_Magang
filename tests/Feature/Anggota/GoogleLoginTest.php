<?php

namespace Tests\Feature\Anggota;

use App\Models\Admin;
use App\Models\Anggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private Anggota $anggota;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'https://prestik.test/login/google/callback',
        ]);

        $admin = Admin::create([
            'username' => 'admin_google_test',
            'password' => 'Admin123Kalsel#',
            'nama' => 'Admin Google Test',
            'wajib_ganti_password' => false,
        ]);

        $this->anggota = Anggota::create([
            'id_admin' => $admin->id_admin,
            'nrp' => '80010089',
            'nama' => 'Personel Google Test',
            'email' => 'personel.pribadi@gmail.com',
            'password' => 'Personel123#',
            'wajib_ganti_password' => false,
            'jabatan' => 'Bintara',
            'unit_kerja' => 'Bid TIK',
            'status' => 'aktif',
        ]);
    }

    public function test_login_page_shows_google_sign_in_option(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('atau')
            ->assertSee('Email (Pribadi atau Kedinasan)')
            ->assertSee('Masuk dengan Google')
            ->assertSee(route('login.google'));
    }

    public function test_google_redirect_starts_oauth_when_configured(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'https://prestik.test/login/google/callback',
        ]);
        Socialite::fake('google');

        $response = $this->get(route('login.google'));

        $response->assertRedirect('https://socialite.fake/google/authorize');
    }

    public function test_google_redirect_reports_missing_oauth_configuration(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => null,
        ]);

        $response = $this->get(route('login.google'));

        $response->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Login Google belum dikonfigurasi. Silakan gunakan email dan password.');
    }

    public function test_verified_google_email_logs_in_matching_active_personel(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'email' => $this->anggota->email,
            'email_verified' => true,
        ]));

        $response = $this->get(route('login.google.callback'));

        $response->assertRedirect(route('presensi.index'));
        $this->assertAuthenticatedAs($this->anggota, 'anggota');
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'email' => $this->anggota->email,
            'email_verified' => false,
        ]));

        $response = $this->get(route('login.google.callback'));

        $response->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Email Google tidak terverifikasi. Gunakan email Google yang terdaftar.');
        $this->assertGuest('anggota');
    }

    public function test_google_email_without_personel_account_is_rejected(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'email' => 'unregistered@bidtik.polri.go.id',
            'email_verified' => true,
        ]));

        $response = $this->get(route('login.google.callback'));

        $response->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Email Google belum terdaftar sebagai akun personel. Silakan hubungi administrator.');
        $this->assertGuest('anggota');
        $this->assertDatabaseCount('anggota', 1);
    }

    public function test_email_and_password_login_remains_available(): void
    {
        $response = $this->post(route('login.proses'), [
            'email' => $this->anggota->email,
            'password' => 'Personel123#',
        ]);

        $response->assertRedirect(route('presensi.index'));
        $this->assertAuthenticatedAs($this->anggota, 'anggota');
    }

    public function test_inactive_personel_cannot_log_in_with_google(): void
    {
        $this->anggota->update(['status' => 'nonaktif']);
        Socialite::fake('google', GoogleUser::fake([
            'email' => $this->anggota->email,
            'email_verified' => true,
        ]));

        $response = $this->get(route('login.google.callback'));

        $response->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Status keanggotaan Anda nonaktif. Silakan hubungi administrator.');
        $this->assertGuest('anggota');
    }
}
