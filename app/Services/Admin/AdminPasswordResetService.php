<?php

namespace App\Services\Admin;

use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\OtpChallenge;
use App\Notifications\AdminPasswordResetCode;
use App\Repositories\Admin\AdminPasswordResetRepository;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminPasswordResetService
{
    private const MAX_CODES_PER_HOUR = 5;

    public function __construct(
        private readonly AdminPasswordResetRepository $repository,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Issue a reset code. The outcome never reveals whether the email belongs to an admin.
     */
    public function sendCode(string $email): void
    {
        $this->enforceSendLimits($email);

        $admin = $this->repository->findActiveAdmin($email);

        if ($admin === null) {
            return;
        }

        $usesFixedCode = app()->environment(['local', 'testing']);
        $code = $usesFixedCode
            ? (string) config('auth_otp.admin_fixed_code')
            : (string) random_int(100000, 999999);

        $this->repository->createChallenge(
            $this->challengeKey($email),
            Hash::make($code),
            now()->addSeconds((int) config('auth_otp.expires_in')),
        );

        if (! $usesFixedCode) {
            try {
                $admin->notify(new AdminPasswordResetCode($code));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $this->activityLogger->log(ActivityCategory::Authentication, 'password_reset_requested', $admin);
    }

    /**
     * @throws ValidationException when the code is wrong, expired or used too many times
     */
    public function reset(string $email, string $code, string $password): void
    {
        $admin = $this->repository->findActiveAdmin($email);
        $challenge = $this->repository->findChallenge($this->challengeKey($email));

        if ($admin === null || $challenge === null || ! $this->isCodeValid($challenge, $code)) {
            throw ValidationException::withMessages(['code' => __('admin.password_reset.invalid_code')]);
        }

        $this->repository->updatePassword($admin, $password);
        $this->activityLogger->log(ActivityCategory::Authentication, 'password_reset', $admin, causer: $admin);
    }

    /**
     * Counts the attempt before checking the code, so parallel guesses cannot exceed the limit.
     */
    private function isCodeValid(OtpChallenge $challenge, string $code): bool
    {
        return $this->repository->claimAttempt($challenge, (int) config('auth_otp.max_attempts'))
            && Hash::check($code, $challenge->code_hash)
            && $this->repository->consumeChallenge($challenge);
    }

    private function enforceSendLimits(string $email): void
    {
        $key = 'admin-password-reset:'.hash('sha256', $email);

        foreach ([[$key, 1], [$key.':hourly', self::MAX_CODES_PER_HOUR]] as [$limitKey, $maxAttempts]) {
            if (RateLimiter::tooManyAttempts($limitKey, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'email' => __('admin.password_reset.wait', ['seconds' => RateLimiter::availableIn($limitKey)]),
                ]);
            }
        }

        RateLimiter::hit($key, (int) config('auth_otp.cooldown_seconds'));
        RateLimiter::hit($key.':hourly', 3600);
    }

    private function challengeKey(string $email): string
    {
        return 'admin:'.hash('sha256', $email);
    }
}
