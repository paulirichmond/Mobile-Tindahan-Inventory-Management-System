<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_be_created(): void
    {
        $response = $this->postJson('/api/customers', [
            'customer_name' => 'Juan Dela Cruz',
            'contact_number' => '09123456789',
            'address' => 'Sample Address',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.customer_name', 'Juan Dela Cruz');

        $this->assertDatabaseHas('customers', [
            'customer_name' => 'Juan Dela Cruz',
        ]);
    }

    public function test_customers_with_balance_are_returned(): void
    {
        Customer::create([
            'customer_name' => 'Has Utang',
            'total_balance' => 100,
        ]);

        Customer::create([
            'customer_name' => 'No Utang',
            'total_balance' => 0,
        ]);

        $this->getJson('/api/customers/with-balance')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer_name', 'Has Utang');
    }
}
