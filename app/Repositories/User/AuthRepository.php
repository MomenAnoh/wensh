<?php

namespace App\Repositories\User;

use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Carbon;

class AuthRepository
{
    public function createOtpChallenge(string $phoneKey, string $codeHash, Carbon $expiresAt): OtpChallenge
    {
        return OtpChallenge::query()->updateOrCreate(
            ['phone' => $phoneKey],
            [
                'code_hash' => $codeHash,
                'expires_at' => $expiresAt,
                'attempts' => 0,
                'consumed_at' => null,
            ],
        );
    }

    public function findOtpChallenge(string $phoneKey): ?OtpChallenge
    {
        return OtpChallenge::query()->where('phone', $phoneKey)->first();
    }

    public function incrementAttempts(OtpChallenge $challenge): void
    {
        $challenge->increment('attempts');
    }

    public function consumeOtpChallenge(OtpChallenge $challenge): bool
    {
        return OtpChallenge::query()
            ->whereKey($challenge->getKey())
            ->whereNull('consumed_at')
            ->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]) === 1;
    }

    public function findOrCreateVerifiedUser(string $phoneCode, string $phone): User
    {
        $user = User::withTrashed()->firstOrCreate(
            ['phone_code' => $phoneCode, 'phone' => $phone],
            ['phone_verified_at' => now()],
        );

        if ($user->trashed()) {
            $user->restore();
        }

        if ($user->phone_verified_at === null) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        return $user->refresh();
    }
}
