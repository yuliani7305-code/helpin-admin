<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_methods_are_available(): void
    {
        $response = $this->getJson('/api/v1/payments/methods');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['code' => 'cash'])
            ->assertJsonFragment(['code' => 'wallet'])
            ->assertJsonFragment(['code' => 'qris']);
    }

    public function test_customer_can_create_cash_payment(): void
    {
        $user = User::factory()->customer()->active()->create();
        Sanctum::actingAs($user);

        $order = $this->createOrderFor($user, 'cash');

        $response = $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => 'cash',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.payment_method', 'cash')
            ->assertJsonPath('transaction.gateway', 'cash');
    }

    public function test_customer_can_create_simulated_qris_payment_without_midtrans_key(): void
    {
        config(['payment.midtrans.server_key' => null]);

        $user = User::factory()->customer()->active()->create();
        Sanctum::actingAs($user);

        $order = $this->createOrderFor($user, 'qris');

        $response = $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => 'qris',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.payment_method', 'qris')
            ->assertJsonPath('transaction.gateway_status', 'simulated_pending')
            ->assertJsonStructure(['transaction' => ['payment_url', 'qr_string']]);
    }

    public function test_customer_can_list_and_show_transactions(): void
    {
        $user = User::factory()->customer()->active()->create();
        Sanctum::actingAs($user);

        $order = $this->createOrderFor($user, 'cash');
        $paymentResponse = $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => 'cash',
        ]);
        $transactionId = $paymentResponse->json('transaction.id');

        $this->getJson('/api/v1/transactions')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data.0.id', $transactionId);

        $this->getJson("/api/v1/transactions/{$transactionId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.id', $transactionId);
    }

    public function test_customer_can_top_up_and_pay_order_with_helpin_wallet(): void
    {
        $user = User::factory()->customer()->active()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/wallet/topups', [
            'amount' => 150000,
        ])->assertCreated()
            ->assertJsonPath('wallet.balance', 150000);

        $order = $this->createOrderFor($user, 'wallet');

        $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => 'wallet',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.payment_method', 'wallet')
            ->assertJsonPath('transaction.gateway', 'wallet')
            ->assertJsonPath('transaction.status', 'success');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 50000,
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id,
            'type' => 'payment',
            'direction' => 'debit',
            'reference_id' => $order->id,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
            'payment_method' => 'wallet',
        ]);
    }

    public function test_wallet_payment_fails_when_balance_is_not_enough(): void
    {
        $user = User::factory()->customer()->active()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/wallet/topups', [
            'amount' => 20000,
        ])->assertCreated();

        $order = $this->createOrderFor($user, 'wallet');

        $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => 'wallet',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 20000,
        ]);
    }

    public function test_worker_wallet_increases_when_wallet_order_is_completed(): void
    {
        $customer = User::factory()->customer()->active()->create();
        $workerUser = User::factory()->worker()->active()->create();
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-wallet-payout-'.uniqid(),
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
        $this->postJson('/api/v1/wallet/topups', ['amount' => 150000])->assertCreated();

        $order = Order::factory()->waiting()->create([
            'customer_id' => $customer->id,
            'worker_id' => $worker->id,
            'category_id' => $category->id,
            'payment_method' => 'wallet',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'platform_fee' => 5000,
            'worker_earning' => 95000,
        ]);

        $this->postJson("/api/v1/orders/{$order->id}/payments", [
            'payment_method' => 'wallet',
        ])->assertCreated();

        $this->postJson("/api/v1/orders/{$order->id}/complete")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $workerUser->id,
            'balance' => 95000,
        ]);

        $this->assertSame(1, WalletTransaction::where('user_id', $workerUser->id)
            ->where('type', 'payout')
            ->where('reference_id', $order->id)
            ->count());
    }

    private function createOrderFor(User $user, string $paymentMethod): Order
    {
        $category = ServiceCategory::create([
            'name' => 'Bersih Rumah',
            'slug' => 'bersih-rumah-test-'.uniqid(),
            'emoji' => 'BR',
            'color' => '#2563EB',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return Order::factory()->waiting()->create([
            'customer_id' => $user->id,
            'category_id' => $category->id,
            'payment_method' => $paymentMethod,
            'subtotal' => 100000,
            'total_amount' => 100000,
            'platform_fee' => $paymentMethod === 'cash' ? 0 : 5000,
            'worker_earning' => $paymentMethod === 'cash' ? 100000 : 95000,
        ]);
    }
}
