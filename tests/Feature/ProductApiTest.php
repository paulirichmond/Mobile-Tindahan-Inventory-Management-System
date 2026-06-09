<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_created_and_found_by_barcode(): void
    {
        $response = $this->postJson('/api/products', [
            'barcode' => '4800012345678',
            'product_name' => 'Coke Sakto',
            'category' => 'Drinks',
            'price' => 20,
            'stock_quantity' => 12,
            'low_stock_threshold' => 5,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.product_name', 'Coke Sakto');

        $this->getJson('/api/products/barcode/4800012345678')
            ->assertOk()
            ->assertJsonPath('data.product_name', 'Coke Sakto');
    }

    public function test_low_stock_endpoint_returns_low_stock_products(): void
    {
        Product::create([
            'product_name' => 'Lucky Me',
            'price' => 15,
            'stock_quantity' => 2,
            'low_stock_threshold' => 5,
        ]);

        $this->getJson('/api/products/low-stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_name', 'Lucky Me');
    }
}
