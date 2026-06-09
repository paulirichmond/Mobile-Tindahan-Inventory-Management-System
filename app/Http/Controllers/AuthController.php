<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'mobile_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'role' => ['nullable', Rule::in(['owner', 'cashier'])],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            ...$validated,
            'role' => $validated['role'] ?? 'owner',
            'is_active' => true,
        ]);

        $token = $this->createToken($user);

        return response()->json([
            'message' => 'Account registered successfully.',
            'token' => $token,
            'data' => $user,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $validated['username'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'The provided credentials are incorrect.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => 'This account is inactive.',
            ]);
        }

        $token = $this->createToken($user);

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'data' => $user,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->userFromBearerToken($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->userFromBearerToken($request);

        $user->update([
            'api_token_hash' => null,
        ]);

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }

    private function createToken(User $user): string
    {
        $token = Str::random(80);

        $user->update([
            'api_token_hash' => hash('sha256', $token),
        ]);

        return $token;
    }

    private function userFromBearerToken(Request $request): User
    {
        $token = $request->bearerToken();

        if (! $token) {
            throw ValidationException::withMessages([
                'token' => 'Bearer token is required.',
            ]);
        }

        $user = User::where('api_token_hash', hash('sha256', $token))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'token' => 'Token is invalid or expired.',
            ]);
        }

        return $user;
    }
}
