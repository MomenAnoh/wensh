<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DriverIndexRequest;
use App\Services\Admin\AdminDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AdminDashboardService $dashboardService): View
    {
        return view('admin.dashboard', $dashboardService->dashboardData());
    }

    public function drivers(DriverIndexRequest $request, AdminDashboardService $dashboardService): View
    {
        return view('admin.drivers.index', $dashboardService->driversData($request->validated('status')));
    }
}
