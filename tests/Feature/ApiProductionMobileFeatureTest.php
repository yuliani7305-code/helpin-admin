<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Promo;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiProductionMobileFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_user_can_register_device_token(): void
    {
        $user = User::factory()->customer()->active()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/device-tokens', [
            'token' => str_repeat('a', 32),
            'platform' => 'android',
            'device_name' => 'Pixel Test',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('device_token.platform', 'android');

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'platform' => 'android',
        ]);
    }

    public function test_order_chat_attachment_is_uploaded_and_saved(): void
    {
        Storage::fake('public');
        config(['mobile.attachment_disk' => 'public']);

        [$customer, $workerUser, $order] = $this->makeAssignedOrder('confirmed');
        Sanctum::actingAs($customer);

        $response = $this->post("/api/v1/orders/{$order->id}/messages", [
            'type' => 'image',
            'attachment' => UploadedFile::fake()->image('bukti.png'),
        ], ['Accept' => 'application/json']);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.receiver_id', $workerUser->id)
            ->assertJsonPath('message.message', '')
            ->assertJsonPath('message.type', 'image');

        $chat = $response->json('message');
        $this->assertNotEmpty($chat['attachment_url']);
        $this->assertDatabaseHas('chats', [
            'order_id' => $order->id,
            'attachment_name' => 'bukti.png',
        ]);
    }

    public function test_worker_can_update_location_and_customer_can_read_latest(): void
    {
        [$customer, $workerUser, $order] = $this->makeAssignedOrder('confirmed');

        Sanctum::actingAs($workerUser);
        $storeResponse = $this->postJson("/api/v1/worker/orders/{$order->id}/locations", [
            'latitude' => -6.2,
            'longitude' => 106.816666,
            'accuracy' => 12,
            'heading' => 90,
            'speed' => 4,
        ]);

        $storeResponse
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('location.latitude', -6.2);

        Sanctum::actingAs($customer);
        $latestResponse = $this->getJson("/api/v1/orders/{$order->id}/locations/latest");

        $latestResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('location.longitude', 106.816666);
    }

    public function test_customer_can_save_address_from_current_location(): void
    {
        $customer = User::factory()->customer()->active()->create();
        Sanctum::actingAs($customer);

        $response = $this->postJson('/api/v1/addresses', [
            'label' => 'Lokasi Saat Ini',
            'latitude' => -6.175392,
            'longitude' => 106.827153,
            'accuracy' => 10,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('address.label', 'Lokasi Saat Ini')
            ->assertJsonPath('address.address', '-6.175392, 106.827153')
            ->assertJsonPath('address.accuracy', 10)
            ->assertJsonPath('address.source', 'current_location')
            ->assertJsonPath('address.is_default', true);

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $customer->id,
            'source' => 'current_location',
        ]);
    }

    public function test_customer_can_mark_only_one_saved_address_as_default(): void
    {
        $customer = User::factory()->customer()->active()->create();
        Sanctum::actingAs($customer);

        $first = $this->postJson('/api/v1/addresses', [
            'label' => 'Rumah',
            'address' => 'Jakarta Pusat',
        ])->json('address');

        $second = $this->postJson('/api/v1/addresses', [
            'label' => 'Kantor',
            'address' => 'Jakarta Selatan',
            'is_default' => true,
        ])->json('address');

        $response = $this->getJson('/api/v1/addresses');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('addresses.0.id', $second['id'])
            ->assertJsonPath('addresses.0.is_default', true);

        $this->assertDatabaseHas('customer_addresses', [
            'id' => $first['id'],
            'is_default' => false,
        ]);
    }

    public function test_worker_can_list_assigned_customer_orders(): void
    {
        [$customer, $workerUser, $order] = $this->makeAssignedOrder('confirmed');

        Sanctum::actingAs($workerUser);
        $response = $this->getJson('/api/v1/worker/orders');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data.0.id', $order->id)
            ->assertJsonPath('data.data.0.customer.id', $customer->id)
            ->assertJsonPath('data.data.0.worker.user.id', $workerUser->id);
    }

    public function test_worker_can_save_multiple_skills_and_customer_can_find_them(): void
    {
        $customer = User::factory()->customer()->active()->create();
        $workerUser = User::factory()->worker()->active()->create();
        $cleaning = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-multi-skill-test',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $video = ServiceCategory::create([
            'name' => 'Edit Video',
            'slug' => 'edit-video-multi-skill-test',
            'emoji' => 'EV',
            'color' => '#DC2626',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $worker = Worker::create([
            'user_id' => $workerUser->id,
            'category_id' => $cleaning->id,
            'verification_status' => 'verified',
            'availability' => 'available',
        ]);

        Sanctum::actingAs($workerUser);
        $updateResponse = $this->putJson('/api/v1/worker/profile', [
            'category_ids' => [$cleaning->id, $video->id],
            'availability' => 'available',
            'bio' => 'Siap bersih rumah dan edit video.',
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('worker.service_categories.1.name', 'Edit Video');

        $this->assertDatabaseHas('service_category_worker', [
            'worker_id' => $worker->id,
            'service_category_id' => $video->id,
        ]);

        Sanctum::actingAs($customer);
        $listResponse = $this->getJson("/api/v1/workers?category_id={$video->id}");

        $listResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data.0.user.name', $workerUser->name)
            ->assertJsonPath('data.data.0.matched_category_id', (string) $video->id);
    }

    public function test_customer_order_uses_selected_worker_not_random_worker(): void
    {
        $customer = User::factory()->customer()->active()->create();
        $firstWorkerUser = User::factory()->worker()->active()->create(['name' => 'Budi Santoso']);
        $selectedWorkerUser = User::factory()->worker()->active()->create(['name' => 'Yuli']);
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-selected-worker-test',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        Worker::create([
            'user_id' => $firstWorkerUser->id,
            'category_id' => $category->id,
            'verification_status' => 'verified',
            'availability' => 'available',
        ]);
        $selectedWorker = Worker::create([
            'user_id' => $selectedWorkerUser->id,
            'category_id' => $category->id,
            'verification_status' => 'verified',
            'availability' => 'available',
        ]);

        Sanctum::actingAs($customer);
        $response = $this->postJson('/api/v1/orders', [
            'category_id' => $category->id,
            'worker_id' => $selectedWorker->id,
            'description' => 'Bersih rumah 2 jam',
            'location' => 'Jakarta Selatan',
            'payment_method' => 'cash',
            'total_amount' => 120000,
            'scheduled_at' => now()->addDay()->toIso8601String(),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.worker_id', $selectedWorker->id)
            ->assertJsonPath('order.worker.user.name', 'Yuli');
    }

    public function test_customer_can_create_order_with_saved_address(): void
    {
        $customer = User::factory()->customer()->active()->create();
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-saved-address-test',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Sanctum::actingAs($customer);
        $address = $this->postJson('/api/v1/addresses', [
            'label' => 'Rumah',
            'address' => 'Jl. Sudirman No. 12, Jakarta Pusat',
            'latitude' => -6.2,
            'longitude' => 106.816666,
            'source' => 'current_location',
        ])->json('address');

        $response = $this->postJson('/api/v1/orders', [
            'category_id' => $category->id,
            'description' => 'Bersih rumah 2 jam',
            'customer_address_id' => $address['id'],
            'payment_method' => 'cash',
            'total_amount' => 120000,
            'scheduled_at' => now()->addDay()->toIso8601String(),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.location', 'Jl. Sudirman No. 12, Jakarta Pusat')
            ->assertJsonPath('order.location_lat', -6.2);
    }

    public function test_new_customer_gets_bersih_rumah_promo_automatically(): void
    {
        $this->makeNewUserPromo();

        $customer = User::factory()->customer()->active()->create();
        $workerUser = User::factory()->worker()->active()->create();
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $worker = Worker::create([
            'user_id' => $workerUser->id,
            'category_id' => $category->id,
            'verification_status' => 'verified',
            'availability' => 'available',
        ]);

        Sanctum::actingAs($customer);
        $response = $this->postJson('/api/v1/orders', [
            'category_id' => $category->id,
            'worker_id' => $worker->id,
            'description' => 'Bersih rumah 2 jam',
            'location' => 'Jakarta Selatan',
            'payment_method' => 'cash',
            'total_amount' => 120000,
            'scheduled_at' => now()->addDay()->toIso8601String(),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.discount_amount', 60000)
            ->assertJsonPath('order.total_amount', 60000);

        $this->assertDatabaseHas('promos', [
            'code' => 'NEWUSER50',
            'used_count' => 1,
        ]);
    }

    private function makeAssignedOrder(string $status): array
    {
        $customer = User::factory()->customer()->active()->create();
        $workerUser = User::factory()->worker()->active()->create();
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-production-test',
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $worker = Worker::create([
            'user_id' => $workerUser->id,
            'category_id' => $category->id,
            'verification_status' => 'verified',
            'availability' => 'available',
        ]);
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'worker_id' => $worker->id,
            'category_id' => $category->id,
            'status' => $status,
        ]);

        return [$customer, $workerUser, $order];
    }

    private function makeNewUserPromo(): Promo
    {
        return Promo::create([
            'code' => 'NEWUSER50',
            'description' => 'Diskon 50% Bersih Rumah untuk pengguna baru',
            'discount_type' => 'percentage',
            'discount_value' => 50,
            'max_discount' => 100000,
            'min_transaction' => 0,
            'quota' => 1000,
            'used_count' => 0,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'is_active' => true,
            'applicable_categories' => ['bersih-rumah'],
        ]);
    }
}
