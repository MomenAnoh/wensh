<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\CountryResource;
use App\Services\CountryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function __construct(private readonly CountryService $countryService) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            __('api.countries.loaded'),
            CountryResource::collection($this->countryService->active())->resolve($request),
        );
    }
}
