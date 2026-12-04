<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function admin(): User
    {
        return User::where('mobile', '09120000000')->firstOrFail();
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('ورود به سامانه');
    }

    public function test_admin_can_login_with_mobile(): void
    {
        $response = $this->post(route('login.store'), [
            'login'    => '09120000000',
            'password' => 'Admin@1405',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_admin_can_login_with_email(): void
    {
        $this->post(route('login.store'), [
            'login'    => 'admin@idehban-almas.local',
            'password' => 'Admin@1405',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $this->post(route('login.store'), [
            'login'    => '09120000000',
            'password' => 'wrong-password-1',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_locks_after_max_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'login'    => '09120000000',
                'password' => 'wrong-password-'.$i,
            ]);
        }

        $this->assertTrue(RateLimiter::tooManyAttempts('login:'.sha1('09120000000|127.0.0.1'), 5));

        // تلاش ششم باید پیام قفل برگرداند
        $response = $this->post(route('login.store'), [
            'login'    => '09120000000',
            'password' => 'Admin@1405',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::where('mobile', '09120000010')->firstOrFail();
        $user->update(['status' => 'inactive']);

        $this->post(route('login.store'), [
            'login'    => '09120000010',
            'password' => 'User@1405',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_inactive_user_session_is_terminated_by_middleware(): void
    {
        $user = User::where('mobile', '09120000010')->firstOrFail();

        $this->actingAs($user);
        $user->update(['status' => 'inactive']);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout_destroys_session(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }
}
