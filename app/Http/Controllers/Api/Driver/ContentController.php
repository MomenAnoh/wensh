<?php

namespace App\Http\Controllers\Api\Driver;

use App\Enums\AudienceType;
use App\Http\Controllers\Controller;
use App\Services\User\ContentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ContentController extends Controller
{
    public function __construct(private readonly ContentService $contentService) {}

    public function termsAndConditions(): JsonResponse
    {
        return ApiResponse::success(
            __('api.content.loaded'),
            $this->contentService->termsAndConditions(AudienceType::Wensh),
        );
    }

    public function privacyPolicy(): JsonResponse
    {
        return ApiResponse::success(
            __('api.content.loaded'),
            $this->contentService->privacyPolicy(AudienceType::Wensh),
        );
    }

    public function aboutUs(): JsonResponse
    {
        return ApiResponse::success(
            __('api.content.loaded'),
            $this->contentService->aboutUs(AudienceType::Wensh),
        );
    }

    public function faqs(): JsonResponse
    {
        return ApiResponse::success(
            __('api.content.loaded'),
            $this->contentService->faqs(AudienceType::Wensh),
        );
    }
}
