<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminLocaleRequest;
use App\Services\Admin\AdminLocaleService;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    public function update(UpdateAdminLocaleRequest $request, AdminLocaleService $localeService): RedirectResponse
    {
        $localeService->update($request->session(), $request->validated('locale'));

        return back();
    }
}
