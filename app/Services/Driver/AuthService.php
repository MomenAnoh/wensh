<?php

namespace App\Services\Driver;

use App\Models\OtpChallenge;
use App\Models\Wensh;
use App\Repositories\Driver\AuthRepository;
use App\Services\User\OtpDeliveryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthService
{
    public function __construct(
        private readonly AuthRepository $authRepository,
        private readonly OtpDeliveryService $otpDeliveryService,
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

        return [
            'expires_in' => (int) config('auth_otp.expires_in'),
            'resend_after' => $cooldownSeconds,
            'otp' => app()->environment(['local', 'testing']) ? $code : null,
        ];
    }

    /** @return array{wensh: Wensh|null, token: string|null} */
    public function verifyOtp(string $phoneCode, string $phone, string $code): array
    {
        $phoneKey = $this->phoneKey($phoneCode, $phone);
        $challenge = $this->authRepository->findOtpChallenge($phoneKey);

        if ($this->isChallengeInvalid($challenge)) {
            $this->invalidOtp();
        }

        $this->authRepository->incrementAttempts($challenge);

        if (! Hash::check($code, $challenge->code_hash)) {
            $this->invalidOtp();
        }

        $wensh = $this->authRepository->findWensh($phoneCode, $phone);

        if (! $this->authRepository->verifyOtpChallenge($challenge, $wensh !== null)) {
            $this->invalidOtp();
        }

        return [
            'wensh' => $wensh,
            'token' => $wensh === null ? null : auth('wensh')->login($wensh),
        ];
    }

    /** @param array<string, mixed> $data @return array{wensh: Wensh, token: string} */
    public function register(array $data): array
    {
        $phoneKey = $this->phoneKey($data['phone_code'], $data['phone']);
        $uploadedPaths = ['public' => [], 'local' => []];

        try {
            $photoPath = $this->storeUpload($data['photo'], 'wenshes/profiles', 'public');
            $uploadedPaths['public'][] = $photoPath;
            $licensePath = $this->storeUpload($data['license_image'], 'wenshes/licenses', 'local');
            $uploadedPaths['local'][] = $licensePath;
            $truckPath = $this->storeUpload($data['truck_image'], 'wenshes/trucks', 'local');
            $uploadedPaths['local'][] = $truckPath;

            $wensh = DB::transaction(function () use ($data, $phoneKey, $photoPath, $licensePath, $truckPath): Wensh {
                $challenge = $this->authRepository->findOtpChallengeForUpdate($phoneKey);

                if (
                    $challenge === null
                    || $challenge->verified_at === null
                    || $challenge->consumed_at !== null
                    || $challenge->expires_at->isPast()
                ) {
                    throw ValidationException::withMessages([
                        'phone' => [__('api.driver.phone_not_verified')],
                    ]);
                }

                if (! $this->authRepository->consumeOtpChallenge($challenge)) {
                    throw ValidationException::withMessages([
                        'phone' => [__('api.driver.phone_not_verified')],
                    ]);
                }

                return $this->authRepository->createWensh([
                    'full_name' => $data['full_name'],
                    'phone_code' => $data['phone_code'],
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?? null,
                    'phone_verified_at' => $challenge->verified_at,
                    'photo' => $photoPath,
                    'lisence_image' => $licensePath,
                    'truck_image' => $truckPath,
                    'truck_plate_number' => $data['truck_plate_number'],
                    'coverage_radius_km' => $data['coverage_radius_km'],
                    'is_active' => false,
                    'is_veryfaied' => false,
                    'verification_status' => 'pending',
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $disk => $paths) {
                Storage::disk($disk)->delete($paths);
            }

            throw $exception;
        }

        return [
            'wensh' => $wensh,
            'token' => auth('wensh')->login($wensh),
        ];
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

    private function invalidOtp(): never
    {
        throw ValidationException::withMessages([
            'code' => [__('api.auth.invalid_otp')],
        ]);
    }
}
