<?php

namespace App\Repositories\Admin;

use App\Models\Admin;
use App\Models\OtpChallenge;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AdminPasswordResetRepository
{
    public function findActiveAdmin(string $email): ?Admin
    {
        return Admin::query()->where('email', $email)->where('is_active', true)->first();
    }

    public function createChallenge(string $key, string $codeHash, Carbon $expiresAt): OtpChallenge
    {
        return OtpChallenge::query()->updateOrCreate(
            ['phone' => $key],
            [
                'code_hash' => $codeHash,
                'expires_at' => $expiresAt,
                'attempts' => 0,
                'consumed_at' => null,
                'verified_at' => null,
            ],
        );
    }

    public function findChallenge(string $key): ?OtpChallenge
    {
        return OtpChallenge::query()->where('phone', $key)->first();
    }

    public function claimAttempt(OtpChallenge $challenge, int $maxAttempts): bool
    {
        return OtpChallenge::query()
            ->whereKey($challenge->getKey())
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', $maxAttempts)
            ->increment('attempts') === 1;
    }

    public function consumeChallenge(OtpChallenge $challenge): bool
    {
        return OtpChallenge::query()
            ->whereKey($challenge->getKey())
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now(), 'updated_at' => now()]) === 1;
    }

    /**
     * Rotating the remember token signs out browsers that used "remember me".
     */
    public function updatePassword(Admin $admin, string $password): void
    {
        $admin->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();
    }
}
