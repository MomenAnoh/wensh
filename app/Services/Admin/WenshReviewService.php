<?php

namespace App\Services\Admin;

use App\Models\Wensh;
use App\Repositories\Admin\WenshRepository;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class WenshReviewService
{
    public function __construct(private readonly WenshRepository $repository) {}

    public function approve(Wensh $wensh): void
    {
        $this->repository->approve($wensh);
    }

    public function reject(Wensh $wensh, string $reason): void
    {
        $this->repository->reject($wensh, $reason);
    }

    public function document(Wensh $wensh, string $document): SymfonyResponse
    {
        $path = $this->repository->documentPath($wensh, $document);
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
