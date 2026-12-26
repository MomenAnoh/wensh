<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLogIndexRequest;
use App\Repositories\Admin\ActivityLogRepository;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    private const FILTER_KEYS = ['category', 'event', 'causer', 'search', 'date_from', 'date_to'];

    public function index(ActivityLogIndexRequest $request, ActivityLogRepository $repository): View
    {
        $filters = $request->validated();

        return view('admin.activity.index', [
            'logs' => $repository->paginate($filters),
            'filters' => collect(self::FILTER_KEYS)
                ->mapWithKeys(fn (string $key): array => [$key => $filters[$key] ?? null])
                ->all(),
            'categoryCounts' => $repository->countsByCategory(),
            'events' => $repository->events(),
        ]);
    }
}
