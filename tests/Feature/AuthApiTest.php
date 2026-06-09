<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'store_name' => 'Pauli Store',
            'owner_name' => 'Pauli',
            'name' => 'Pauli',
            'username' => 'pauli',
            'email' => 'pauli@example.com',
            'mobile_number' => '09123456789',
            'address' => 'Sample Address',
            'password' => 'password123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonStructure(['message', 'token', 'data' => ['id', 'username']]);

        $this->assertDatabaseHas('users', [
            'username' => 'pauli',
            'role' => 'owner',
        ]);
    }

    public function test_user_can_login_and_fetch_profile(): void
    {
        User::factory()->create([
            'username' => 'owner',
            'password' => 'password123',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'username' => 'owner',
            'password' => 'password123',
        ]);

        $token = $login->assertOk()->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.username', 'owner');
    }
}
