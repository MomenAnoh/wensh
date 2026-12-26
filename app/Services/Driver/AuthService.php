<?php

namespace App\Services\Driver;

use App\Enums\ActivityCategory;
use App\Models\OtpChallenge;
use App\Models\Wensh;
use App\Repositories\Driver\AuthRepository;
use App\Services\ActivityLogger;
use App\Services\Admin\AdminNotificationService;
use App\Services\User\OtpDeliveryService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly AuthRepository $authRepository,
        private readonly OtpDeliveryService $otpDeliveryService,
        private readonly ActivityLogger $activityLogger,
        private readonly AdminNotificationService $adminNotificationService,
    ) {}

    /** @return array{expires_in: int, resend_after: int, otp: string|null} */
    public function sendOtp(string $phoneCode, string $phone): array
    {
        $phoneKey = $this->phoneKey($phoneCode, $phone);
        $rateLimitKey = 'driver-otp-send:'.hash('sha256', $phoneKey);
        $cooldownSeconds = (int) config('auth_otp.cooldown_seconds');

        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            abort(429);
        }

        $code = (string) config('auth_otp.fixed_code');
        RateLimiter::hit($rateLimitKey, $cooldownSeconds);
        $this->otpDeliveryService->deliver($phoneCode.$phone, $code);
        $this->authRepository->createOtpChallenge(
            $phoneKey,
            Hash::make($code),
            now()->addSeconds((int) config('auth_otp.expires_in')),
        );
        $this->activityLogger->log(ActivityCategory::Authentication, 'otp_sent', subjectLabel: $phoneCode.' '.$phone);

        return [
            'expires_in' => (int) config('auth_otp.expires_in'),
            'resend_after' => $cooldownSeconds,
            'otp' => app()->environment(['local', 'testing']) ? $code : null,
        ];
    }

    /** @return array{wensh: Wensh|null, token: string|null, registration_token: string|null} */
    public function verifyOtp(string $phoneCode, string $phone, string $code): array
    {
        $phoneKey = $this->phoneKey($phoneCode, $phone);
        $challenge = $this->authRepository->findOtpChallenge($phoneKey);

        if ($this->isChallengeInvalid($challenge)) {
            $this->invalidOtp();
        }

        $this->authRepository->incrementAttempts($challenge);

        if (! Hash::check($code, $challenge->code_hash)) {
            $this->activityLogger->log(ActivityCategory::Authentication, 'login_failed', subjectLabel: $phoneCode.' '.$phone);
            $this->invalidOtp();
        }

        $wensh = $this->authRepository->findWensh($phoneCode, $phone);

        if (! $this->authRepository->verifyOtpChallenge($challenge, $wensh !== null)) {
            $this->invalidOtp();
        }

        if ($wensh !== null) {
            $this->activityLogger->log(ActivityCategory::Authentication, 'login', $wensh, causer: $wensh);
        }

        return [
            'wensh' => $wensh,
            'token' => $wensh === null ? null : auth('wensh')->login($wensh),
        ];
    }

    /** @param array<string, mixed> $data @return array{wensh: Wensh, token: string} */
    public function register(array $data)
    {
        $photoPath = $this->storeUpload($data['photo'], 'wenshes/profiles', 'public');
        $uploadedPaths['public'][] = $photoPath;
        $licensePath = $this->storeUpload($data['license_image'], 'wenshes/licenses', 'local');
        $uploadedPaths['local'][] = $licensePath;
        $truckPath = $this->storeUpload($data['truck_image'], 'wenshes/trucks', 'local');
        $uploadedPaths['local'][] = $truckPath;
        $data['photo'] = $photoPath;
        $data['lisence_image'] = $licensePath;
        $data['truck_image'] = $truckPath;
        $wensh = $this->authRepository->createWensh($data);

        if ($wensh !== null) {
            $this->adminNotificationService->driverRegistered($wensh);
        }

        return $wensh;
    }

    private function storeUpload(UploadedFile $file, string $directory, string $disk): string
    {
        $path = $file->store($directory, $disk);

        if ($path === false) {
            throw new \RuntimeException('Driver registration upload could not be stored.');
        }

        return $path;
    }

    private function isChallengeInvalid(?OtpChallenge $challenge): bool
    {
        return $challenge === null
            || $challenge->consumed_at !== null
            || $challenge->expires_at->isPast()
            || $challenge->attempts >= (int) config('auth_otp.max_attempts');
    }

    private function phoneKey(string $phoneCode, string $phone): string
    {
        return 'driver:'.$phoneCode.':'.$phone;
    }

    /**
     * @return array{phone_key: string, phone_code: string, phone: string}
     */
    private function phoneDataFromRegistrationToken(string $registrationToken): array
    {
        try {
            $phoneKey = Crypt::decryptString($registrationToken);
        } catch (DecryptException) {
            $this->invalidRegistrationToken();
        }

        if (preg_match('/^driver:(\+[1-9]\d{0,3}):(\d{7,15})$/D', $phoneKey, $matches) !== 1) {
            $this->invalidRegistrationToken();
        }

        return [
            'phone_key' => $phoneKey,
            'phone_code' => $matches[1],
            'phone' => $matches[2],
        ];
    }

    private function invalidRegistrationToken(): never
    {
        throw ValidationException::withMessages([
            'registration_token' => [__('api.driver.registration_token_invalid')],
        ]);
    }

    private function invalidOtp(): never
    {
        throw ValidationException::withMessages([
            'code' => [__('api.auth.invalid_otp')],
        ]);
    }
}
