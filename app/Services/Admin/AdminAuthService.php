<?php

namespace App\Services\Admin;

use App\Enums\ActivityCategory;
use App\Repositories\Admin\AdminAuthRepository;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;

class AdminAuthService
{
    public function __construct(
        private readonly AdminAuthRepository $repository,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /** @param array{email: string, password: string} $credentials */
    public function attempt(array $credentials, bool $remember): bool
    {
        $succeeded = $this->repository->attempt($credentials, $remember);
        $admin = $succeeded ? Auth::guard('admin')->user() : null;

        $this->activityLogger->log(
            ActivityCategory::Authentication,
            $succeeded ? 'login' : 'login_failed',
            $admin,
            subjectLabel: $succeeded ? null : $credentials['email'],
        );

        return $succeeded;
    }

    public function logout(): void
    {
        $this->activityLogger->log(ActivityCategory::Authentication, 'logout', Auth::guard('admin')->user());
        $this->repository->logout();
    }
}
