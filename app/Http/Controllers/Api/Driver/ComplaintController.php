<?php

namespace App\Http\Controllers\Api\Driver;

use App\Enums\AudienceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Driver\StoreComplaintRequest;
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
            ComplaintTypeResource::collection($complaintService->types(AudienceType::Wensh))->resolve(),
        );
    }

    public function store(StoreComplaintRequest $request, ComplaintService $complaintService): JsonResponse
    {
        $complaint = $complaintService->create(
            AudienceType::Wensh,
            $request->user('wensh')->getKey(),
            $request->validated(),
        );

        return ApiResponse::success(
            __('api.complaints.created'),
            ComplaintResource::make($complaint)->resolve($request),
            201,
        );
    }
}
