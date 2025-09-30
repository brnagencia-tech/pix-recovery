<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()->with('client')->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password_hash)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if ($user->role !== UserRole::MASTER && (! $user->client || ! $user->client->is_active)) {
            return response()->json(['message' => 'Client inactive or not assigned'], 403);
        }

        $deviceName = $credentials['device_name'] ?? $request->header('User-Agent', 'api-client');

        $token = $user->createToken($deviceName, $this->abilitiesForRole($user->role))->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->transformUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->user()) {
            $request->user()->currentAccessToken()?->delete();
        }

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->transformUser($request->user()->loadMissing('client')),
        ]);
    }

    private function transformUser($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role instanceof UserRole ? $user->role->value : $user->role,
            'client' => $user->client ? [
                'id' => $user->client->id,
                'name' => $user->client->name,
                'whatsapp_phone' => $user->client->whatsapp_phone,
            ] : null,
        ];
    }

    private function abilitiesForRole(UserRole $role): array
    {
        return match ($role) {
            UserRole::MASTER => ['*'],
            UserRole::ADMIN => ['clients:read', 'jobs:read', 'jobs:update', 'metrics:read'],
            UserRole::STAFF => ['jobs:read', 'jobs:update'],
        };
    }
}
