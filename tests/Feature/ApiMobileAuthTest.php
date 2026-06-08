<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiMobileAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ayu Mobile',
            'email' => 'ayu.mobile@example.com',
            'phone' => '+6281234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'customer',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'phone', 'role'], 'token']);
    }

    public function test_mobile_user_can_login(): void
    {
        User::factory()->create([
            'name' => 'Ayu Mobile',
            'email' => 'ayu.mobile@example.com',
            'phone' => '+6281234567890',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ayu.mobile@example.com',
            'password' => 'password123',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'phone', 'role'], 'token']);
    }

    public function test_mobile_worker_registration_creates_pending_worker_profile(): void
    {
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-auth-test',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Worker Bersih',
            'email' => 'worker.bersih@example.com',
            'phone' => '+6281234567891',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'worker',
            'category_id' => $category->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.role', 'worker');

        $this->assertDatabaseHas('workers', [
            'category_id' => $category->id,
            'verification_status' => 'pending',
            'availability' => 'available',
        ]);
    }

    public function test_mobile_google_auth_creates_user_and_token(): void
    {
        config(['google.auth.client_ids' => ['google-client-test']]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'google-client-test',
                'iss' => 'https://accounts.google.com',
                'exp' => now()->addHour()->timestamp,
                'email_verified' => 'true',
                'email' => 'google.user@example.com',
                'name' => 'Google User',
                'sub' => 'google-sub-123',
                'picture' => 'https://example.com/avatar.png',
            ]),
        ]);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-google-token',
            'role' => 'customer',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'google.user@example.com')
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', [
            'email' => 'google.user@example.com',
            'google_id' => 'google-sub-123',
            'auth_provider' => 'google',
        ]);
    }

    public function test_mobile_google_auth_can_create_worker_with_selected_category(): void
    {
        config(['google.auth.client_ids' => ['google-worker-client-test']]);

        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah Google',
            'slug' => 'bersih-rumah-google-auth-test',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'google-worker-client-test',
                'iss' => 'https://accounts.google.com',
                'exp' => now()->addHour()->timestamp,
                'email_verified' => true,
                'email' => 'google.worker@example.com',
                'name' => 'Google Worker',
                'sub' => 'google-worker-sub-123',
                'picture' => 'https://example.com/worker-avatar.png',
            ]),
        ]);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-google-worker-token',
            'role' => 'worker',
            'category_id' => $category->id,
            'device_name' => 'Pixel Worker',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'google.worker@example.com')
            ->assertJsonPath('user.role', 'worker')
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('workers', [
            'category_id' => $category->id,
            'verification_status' => 'pending',
            'availability' => 'available',
        ]);
    }
}
