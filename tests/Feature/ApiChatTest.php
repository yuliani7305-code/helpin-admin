<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_worker_can_exchange_order_messages(): void
    {
        $customer = User::factory()->customer()->active()->create();
        $workerUser = User::factory()->worker()->active()->create();
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-chat-test',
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
        $order = Order::factory()->waiting()->create([
            'customer_id' => $customer->id,
            'worker_id' => $worker->id,
            'category_id' => $category->id,
        ]);

        Sanctum::actingAs($customer);
        $sendResponse = $this->postJson("/api/v1/orders/{$order->id}/messages", [
            'message' => 'Halo, bisa datang sekarang?',
            'type' => 'text',
        ]);

        $sendResponse
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.receiver_id', $workerUser->id);

        Sanctum::actingAs($workerUser);
        $listResponse = $this->getJson("/api/v1/orders/{$order->id}/messages");

        $listResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('messages.0.message', 'Halo, bisa datang sekarang?');
    }
}
