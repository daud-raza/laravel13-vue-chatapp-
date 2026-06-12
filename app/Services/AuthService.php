<?php

namespace App\Services;

use App\DTOs\RegisterDTO;
use App\Events\UserOnline;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(RegisterDTO $dto): array
    {
        $user = User::create([
            'name'     => $dto->name,
            'username' => $dto->username,
            'email'    => $dto->email,
            'password' => $dto->password,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return compact('user', 'token');
    }

    public function login(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Revoke all previous tokens for clean sessions
        $user->tokens()->delete();

        $user->update(['is_online' => true, 'last_seen_at' => now()]);

        $token = $user->createToken('auth-token')->plainTextToken;

        try {
            broadcast(new UserOnline($user))->toOthers();
        } catch (\Throwable) {
            // Reverb may not be running in development — login must not fail because of it
        }

        return compact('user', 'token');
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
        $user->update(['is_online' => false, 'last_seen_at' => now()]);
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => $newPassword]);

        // Revoke all other tokens for security
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
    }
}
