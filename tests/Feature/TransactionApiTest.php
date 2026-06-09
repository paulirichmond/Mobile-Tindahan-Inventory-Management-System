<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_checkout_creates_transaction_and_deducts_stock(): void
    {
        $token = Str::random(80);
        $user = User::factory()->create([
            'api_token_hash' => hash('sha256', $token),
        ]);

        $product = Product::create([
            'product_name' => 'Piattos',
            'price' => 18,
            'stock_quantity' => 10,
            'low_stock_threshold' => 3,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/transactions', [
                'payment_method' => 'cash',
                'amount_received' => 50,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.total_amount', '36.00')
            ->assertJsonPath('data.change_amount', '14.00');

        $this->assertSame(8, $product->fresh()->stock_quantity);
    }

    public function test_utang_checkout_adds_to_customer_balance(): void
    {
        $user = User::factory()->create();
        $customer = Customer::create(['customer_name' => 'Aling Nena']);
        $product = Product::create([
            'product_name' => 'Coffee',
            'price' => 8,
            'stock_quantity' => 5,
        ]);

        $this->postJson('/api/transactions', [
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'payment_method' => 'utang',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 3,
                ],
            ],
        ])->assertCreated();

        $this->assertSame('24.00', $customer->fresh()->total_balance);
    }
}
