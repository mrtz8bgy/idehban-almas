<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_registration_page_can_be_rendered(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('ساخت حساب جدید');
    }

    public function test_new_user_can_register_and_get_customer_role(): void
    {
        $response = $this->post(route('register.store'), [
            'fullname' => 'مشتری تستی',
            'mobile'   => '09351234567',
            'email'    => 'test-customer@example.com',
            'password' => 'Passw0rd123',
            'password_confirmation' => 'Passw0rd123',
        ]);

        $user = User::where('mobile', '09351234567')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('customer'));
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_duplicate_mobile_is_rejected(): void
    {
        $this->post(route('register.store'), [
            'fullname' => 'تست تکراری',
            'mobile'   => '09120000000',
            'password' => 'Passw0rd123',
            'password_confirmation' => 'Passw0rd123',
        ])->assertSessionHasErrors('mobile');
    }

    public function test_invalid_mobile_format_is_rejected(): void
    {
        $this->post(route('register.store'), [
            'fullname' => 'فرمت اشتباه',
            'mobile'   => '12345',
            'password' => 'Passw0rd123',
            'password_confirmation' => 'Passw0rd123',
        ])->assertSessionHasErrors('mobile');
    }

    public function test_register_route_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.store'), [
                'fullname' => 'تست'.$i,
                'mobile'   => '0935123456'.$i,
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);
        }

        // ششمین درخواست در یک دقیقه باید 429 بگیرد
        $response = $this->post(route('register.store'), [
            'fullname' => 'تست اضافه',
            'mobile'   => '09359999999',
            'password' => 'Passw0rd123',
            'password_confirmation' => 'Passw0rd123',
        ]);

        $this->assertEquals(429, $response->status());
    }
}
