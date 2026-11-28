<?php

namespace App\Http\Controllers\Api\User;

use App\Enums\AudienceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\User\StoreComplaintRequest;
use App\Http\Resources\Api\ComplaintResource;
use App\Http\Resources\Api\ComplaintTypeResource;
use App\Services\ComplaintService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ComplaintController extends Controller
{
    public function types(ComplaintService $complaintService): JsonResponse
    {
        return ApiResponse::success(
            __('api.complaints.types_loaded'),
            ComplaintTypeResource::collection($complaintService->types(AudienceType::User))->resolve(),
        );
    }

    public function store(StoreComplaintRequest $request, ComplaintService $complaintService): JsonResponse
    {
        $complaint = $complaintService->create(
            AudienceType::User,
            $request->user('api')->getKey(),
            $request->validated(),
        );

        return ApiResponse::success(
            __('api.complaints.created'),
            ComplaintResource::make($complaint)->resolve($request),
            201,
        );
    }
}
