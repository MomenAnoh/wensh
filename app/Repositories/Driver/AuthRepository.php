<?php

namespace App\Repositories\Driver;

use App\Models\OtpChallenge;
use App\Models\Wensh;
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
                'verified_at' => null,
            ],
        );
    }

    public function findOtpChallenge(string $phoneKey): ?OtpChallenge
    {
        return OtpChallenge::query()->where('phone', $phoneKey)->first();
    }

    public function findOtpChallengeForUpdate(string $phoneKey): ?OtpChallenge
    {
        return OtpChallenge::query()->where('phone', $phoneKey)->lockForUpdate()->first();
    }

    public function incrementAttempts(OtpChallenge $challenge): void
    {
        $challenge->increment('attempts');
    }

    public function verifyOtpChallenge(OtpChallenge $challenge, bool $consume): bool
    {
        $now = now();
        $values = ['verified_at' => $now, 'updated_at' => $now];

        if ($consume) {
            $values['consumed_at'] = $now;
        }

        return OtpChallenge::query()
            ->whereKey($challenge->getKey())
            ->whereNull('consumed_at')
            ->where('expires_at', '>', $now)
            ->update($values) === 1;
    }

    public function consumeOtpChallenge(OtpChallenge $challenge): bool
    {
        return OtpChallenge::query()
            ->whereKey($challenge->getKey())
            ->whereNotNull('verified_at')
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['consumed_at' => now(), 'updated_at' => now()]) === 1;
    }

    public function findWensh(string $phoneCode, string $phone): ?Wensh
    {
        $wensh = Wensh::firstOrCreate(
            ['phone_code' => $phoneCode, 'phone' => $phone],
            ['phone_verified_at' => now()],
        );

        return $wensh;
    }

    /** @param array<string, mixed> $attributes */
    public function createWensh(array $attributes)
        {
       $wensh=auth('wensh')->user();
 
       if($wensh){
            $wensh->update($attributes);
            return $wensh;
       }
    }
}
