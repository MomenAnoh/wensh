<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Driver\RegisterWenshRequest;
use App\Http\Requests\Api\Driver\SendOtpRequest;
use App\Http\Requests\Api\Driver\VerifyOtpRequest;
use App\Http\Resources\Api\Driver\WenshResource;
use App\Models\Wensh;
use App\Services\Driver\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function sendOtp(SendOtpRequest $request, AuthService $authService): JsonResponse
    {
        $result = $authService->sendOtp(
            $request->validated('phone_code'),
            $request->validated('phone'),
        );
        $data = [
            'expires_in' => $result['expires_in'],
            'resend_after' => $result['resend_after'],
        ];

        if ($result['otp'] !== null) {
            $data['otp'] = $result['otp'];
        }

        return ApiResponse::success(__('api.auth.otp_sent'), $data);
    }

    public function verifyOtp(VerifyOtpRequest $request, AuthService $authService): JsonResponse
    {
        $result = $authService->verifyOtp(
            $request->validated('phone_code'),
            $request->validated('phone'),
            $request->validated('code'),
        );

        if ($result['wensh'] === null) {
            return ApiResponse::success(__('api.auth.verified'), [
                'phone_verified' => true,
                'registration_required' => true,
            ]);
        }

        return $this->tokenResponse($result['wensh'], $result['token'], __('api.auth.verified'), $request);
    }

    public function register(RegisterWenshRequest $request, AuthService $authService): JsonResponse
    {
        $result = $authService->register($request->validated());

        return $this->tokenResponse($result['wensh'], $result['token'], __('api.driver.registered'), $request, 201);
    }

    public function status(Request $request): JsonResponse
    {
        /** @var Wensh $wensh */
        $wensh = $request->user('wensh');

        return ApiResponse::success(__('api.driver.status_loaded'), [
            'verification_status' => $wensh->verification_status,
            'rejection_reason' => $wensh->rejection_reason,
            'submitted_at' => $wensh->created_at,
        ]);
    }

    private function tokenResponse(
        Wensh $wensh,
        string $token,
        string $message,
        Request $request,
        int $status = 200,
    ): JsonResponse {
        return ApiResponse::success($message, [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => null,
            'wensh' => WenshResource::make($wensh)->resolve($request),
        ], $status);
    }
}
