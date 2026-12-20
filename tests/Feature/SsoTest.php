<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SsoTest extends TestCase
{
    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();

        // Selalu SQLite in-memory, supaya test tidak pernah menyentuh database MySQL asli.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.sso' => [
                'portal_url' => 'https://sso.test/',
                'app_code' => 'oreva',
                'secret' => 'test-secret',
            ],
        ]);
        $this->assertSame('sqlite', Schema::getConnection()->getDriverName());
        foreach ([
            '2014_10_12_000000_create_users_table',
            '2026_12_04_000007_add_remember_token_to_users_table',
            '2026_12_04_000008_add_harus_ganti_password_to_users_table',
            '2026_12_07_000007_create_log_aktivitas_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }

        $this->driver = $this->createUser('00123', 'driver');
    }

    private function createUser(string $nrk, string $role): User
    {
        return User::create([
            'id_kode' => 'A01' . $nrk, 'nrk_kry' => $nrk, 'nama_kry' => 'Budi',
            'password_kry' => 'rahasia123', 'role' => $role,
        ]);
    }

    /** Membuat URL dengan cara yang sama seperti AppLaunchController di Portal. */
    private function callbackUrl(array $overrides = [], string $secret = 'test-secret'): string
    {
        $data = base64_encode(json_encode(array_merge([
            'nrk' => '00123',
            'name' => 'Budi',
            'email' => null,
            'jabatan' => null,
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(2)->timestamp,
            'jti' => (string) Str::uuid(),
        ], $overrides)));

        return '/sso/callback?data=' . urlencode($data) . '&sig=' . hash_hmac('sha256', $data, $secret);
    }

    public function test_sso_logs_in_by_nrk_and_is_remembered(): void
    {
        $this->get($this->callbackUrl())
            ->assertRedirect(route('dashboarddriver'))
            ->assertCookie(Auth::guard()->getRecallerName());

        $this->assertAuthenticatedAs($this->driver);
        $this->assertDatabaseHas('a08_dm_log_aktivitas', ['aktivitas' => 'login', 'user_nrk' => '00123']);
    }

    public function test_non_driver_goes_to_home(): void
    {
        $this->createUser('00456', 'admin');

        $this->get($this->callbackUrl(['nrk' => '00456']))->assertRedirect(route('home'));
    }

    public function test_local_login_still_works_with_or_without_sso_config(): void
    {
        foreach ([config('services.sso'), []] as $sso) {
            config(['services.sso' => $sso]);

            $this->get('/login')->assertOk()->assertSee('name="password"', false);
            $this->post('/login', ['nrk_kry' => '00123', 'password' => 'salah'])->assertSessionHasErrors('nrk_kry');
            $this->assertGuest();
            $this->post('/login', ['nrk_kry' => '00123', 'password' => 'rahasia123'])
                ->assertRedirect(route('dashboarddriver'))
                ->assertCookie(Auth::guard()->getRecallerName());
            $this->assertAuthenticatedAs($this->driver);
            $this->post('/logout')->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_register_and_password_reset_stay_open(): void
    {
        $this->assertTrue(\Route::has('register'));
        $this->assertTrue(\Route::has('password.request'));
        $this->assertTrue(\Route::has('password.reset'));
    }

    public function test_portal_button_only_shows_when_configured(): void
    {
        $this->get('/login')->assertSee('https://sso.test/login?app=oreva', false);

        config(['services.sso.env' => 'development', 'services.sso.return_url' => 'http://127.0.0.1:8000']);
        $this->get('/login')->assertSee('env=development&amp;url=http%3A%2F%2F127.0.0.1%3A8000', false);

        config(['services.sso.portal_url' => null]);
        $this->get('/login')->assertOk()->assertDontSee('Masuk lewat Portal SSO');
    }

    public function test_sso_login_does_not_log_out_other_devices(): void
    {
        $this->post('/login', ['nrk_kry' => '00123', 'password' => 'rahasia123']);
        $token = $this->driver->fresh()->remember_token;
        $this->assertNotEmpty($token);

        $this->get($this->callbackUrl());
        $this->assertSame($token, $this->driver->fresh()->remember_token);
    }

    public function test_bad_requests_are_rejected(): void
    {
        $this->get('/sso/callback')->assertStatus(400);
        $this->get('/sso/callback?data[]=a&sig[]=b')->assertStatus(400);
        $this->get($this->callbackUrl(['jti' => null]))->assertStatus(400);
        $this->get($this->callbackUrl([], 'wrong'))->assertStatus(403);
        $this->get($this->callbackUrl(['nrk' => 'XXX']))->assertStatus(403)->assertSee('belum terdaftar');
        $this->get($this->callbackUrl(['exp' => now()->subSecond()->timestamp]))->assertStatus(419);
        config(['services.sso.secret' => null]);
        $this->get($this->callbackUrl([], ''))->assertStatus(500);
        $this->assertGuest();
    }

    public function test_link_can_only_be_used_once(): void
    {
        $url = $this->callbackUrl();
        $this->get($url)->assertRedirect(route('dashboarddriver'));
        auth()->logout();

        $this->get($url)->assertStatus(409);
        $this->assertGuest();
    }
}
