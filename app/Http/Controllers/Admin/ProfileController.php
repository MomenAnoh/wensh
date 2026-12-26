<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminPasswordRequest;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Repositories\Admin\AdminPasswordResetRepository;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['admin' => $request->user('admin')]);
    }

    public function update(UpdateAdminProfileRequest $request): RedirectResponse
    {
        $request->user('admin')->update($request->safe()->only(['name', 'email']));

        return redirect()->route('admin.profile.edit')->with('status', __('admin.profile.saved'));
    }

    public function updatePassword(
        UpdateAdminPasswordRequest $request,
        AdminPasswordResetRepository $repository,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $admin = $request->user('admin');
        $repository->updatePassword($admin, $request->validated('password'));
        $activityLogger->log(ActivityCategory::Authentication, 'password_changed', $admin);
        $request->session()->regenerate();

        return redirect()->route('admin.profile.edit')->with('status', __('admin.profile.password_saved'));
    }
}
