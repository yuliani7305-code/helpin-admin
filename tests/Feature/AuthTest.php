<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_admin_can_login(): void
    {
        $admin = AdminUser::factory()->create([
            'email'    => 'test@helpin.id',
            'password' => Hash::make('password'),
            'role'     => 'super_admin',
        ]);

        $response = $this->post('/login', [
            'email'    => 'test@helpin.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_wrong_password_fails(): void
    {
        AdminUser::factory()->create(['email' => 'test@helpin.id']);

        $response = $this->post('/login', [
            'email'    => 'test@helpin.id',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_admin_can_logout(): void
    {
        $admin = AdminUser::factory()->create();
        $this->actingAs($admin, 'admin');

        $response = $this->post('/logout');
        $response->assertRedirect('/login');
    }
}
