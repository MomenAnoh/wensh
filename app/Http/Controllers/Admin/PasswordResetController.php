<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetAdminPasswordRequest;
use App\Http\Requests\Admin\SendPasswordResetCodeRequest;
use App\Services\Admin\AdminPasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const EMAIL_SESSION_KEY = 'admin_password_reset_email';

    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function store(SendPasswordResetCodeRequest $request, AdminPasswordResetService $service): RedirectResponse
    {
        $email = $request->validated('email');
        $service->sendCode($email);
        $request->session()->put(self::EMAIL_SESSION_KEY, $email);

        return redirect()->route('admin.password.reset')->with('status', __('admin.password_reset.sent'));
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        return $email === null
            ? redirect()->route('admin.password.request')
            : view('admin.auth.reset-password', ['email' => $email]);
    }

    public function update(ResetAdminPasswordRequest $request, AdminPasswordResetService $service): RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if ($email === null) {
            return redirect()->route('admin.password.request');
        }

        $service->reset($email, $request->validated('code'), $request->validated('password'));
        $request->session()->forget(self::EMAIL_SESSION_KEY);

        return redirect()->route('login')->with('status', __('admin.password_reset.done'));
    }
}
