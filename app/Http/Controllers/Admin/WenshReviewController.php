<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectWenshRequest;
use App\Models\Wensh;
use App\Services\Admin\WenshReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class WenshReviewController extends Controller
{
    public function approve(Wensh $wensh, WenshReviewService $reviewService): RedirectResponse
    {
        $reviewService->approve($wensh);

        return back()->with('status', __('admin.approved_message'));
    }

    public function reject(RejectWenshRequest $request, Wensh $wensh, WenshReviewService $reviewService): RedirectResponse
    {
        $reviewService->reject($wensh, $request->validated('rejection_reason'));

        return back()->with('status', __('admin.rejected_message'));
    }

    public function document(Wensh $wensh, string $document, WenshReviewService $reviewService): Response
    {
        return $reviewService->document($wensh, $document);
    }
}
