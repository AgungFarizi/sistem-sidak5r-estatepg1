<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_session_menggunakan_expire_on_close_dan_tidak_ada_opsi_ingat_saya(): void
    {
        $this->assertTrue((bool) config('session.expire_on_close'));

        $response = $this->get('/masuk');

        $response->assertOk();
        $response->assertDontSee('name="remember"', false);
        $response->assertDontSee('Ingat saya');
    }

    public function test_login_tidak_membuat_remember_cookie_dan_cookie_sesi_habis_saat_browser_tutup(): void
    {
        $user = User::where('username', 'gyak')->firstOrFail();
        $user->forceFill(['remember_token' => 'token-lama'])->save();

        $response = $this->post('/masuk', [
            'username' => 'gyak',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertCookieMissing(Auth::getRecallerName());

        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime());
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_cookie_remember_lama_ditolak_dan_harus_login_ulang(): void
    {
        $user = User::where('username', 'gyak')->firstOrFail();
        $token = Str::random(60);
        $user->forceFill(['remember_token' => $token])->save();

        $recaller = $user->id.'|'.$token.'|'.$user->getAuthPassword();

        $response = $this->withCookie(Auth::getRecallerName(), $recaller)->get('/dashboard');

        $response->assertRedirect('/masuk');
        $this->assertGuest();
        $this->assertNull($user->fresh()->remember_token);
    }
}
