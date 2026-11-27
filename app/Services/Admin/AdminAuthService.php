<?php

namespace App\Services\Admin;

use App\Repositories\Admin\AdminAuthRepository;

class AdminAuthService
{
    public function __construct(private readonly AdminAuthRepository $repository) {}

    /** @param array{email: string, password: string} $credentials */
    public function attempt(array $credentials, bool $remember): bool
    {
        return $this->repository->attempt($credentials, $remember);
    }

    public function logout(): void
    {
        $this->repository->logout();
    }
}
