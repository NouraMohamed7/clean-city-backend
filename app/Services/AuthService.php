<?php

namespace App\Services;

use App\Models\User;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Register new user
     */
    public function register(array $data): array
    {
        // User, company profile and token are created together or not at all,
        // so a failure halfway never leaves a half-registered account behind.
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'] ?? 'user',
                'city_id' => $data['city_id'] ?? null,
                'total_points' => 0,
                'is_active' => true,
            ]);

            // If company role, create company record
            if ($user->role === 'company' && ! empty($data['company'])) {
                Company::create([
                    'user_id' => $user->id,
                    'name' => $data['company']['name'],
                    'city_id' => $data['company']['city_id'],
                    'coverage_areas' => json_encode($data['company']['coverage_areas'] ?? []),
                    'phone' => $data['company']['phone'] ?? null,
                    'email' => $data['email'],
                    'is_active' => true,
                    'latitude' => $data['company']['latitude'] ?? null,
                    'longitude' => $data['company']['longitude'] ?? null,
                ]);
            }

            $token = $user->createToken('cleancity')->plainTextToken;

            return [
                'user' => $user->load('company'),
                'token' => $token,
            ];
        });
    }

    /**
     * Login user
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account has been disabled.'],
            ]);
        }

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $user = Auth::user();
        $token = $user->createToken('cleancity')->plainTextToken;

        return [
            'user' => $user->load('company'),
            'token' => $token,
        ];
    }

    /**
     * Logout user
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    /**
     * Get authenticated user
     */
    public function me(User $user): User
    {
        return $user->load(['city', 'company', 'reports' => fn($q) => $q->latest()->limit(5)]);
    }
}
