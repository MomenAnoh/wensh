<?php

namespace App\Repositories\Admin;

use Illuminate\Support\Facades\Auth;

class AdminAuthRepository
{
    /** @param array{email: string, password: string} $credentials */
    public function attempt(array $credentials, bool $remember): bool
    {
        return Auth::guard('admin')->attempt([...$credentials, 'is_active' => true], $remember);
    }

    public function logout(): void
    {
        Auth::guard('admin')->logout();
    }
}
