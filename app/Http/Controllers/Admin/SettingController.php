<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const IMAGE_FIELDS = ['logo', 'splash_screen'];

    public function index(): View
    {
        return view('admin.settings.index', [
            'setting' => Setting::current(),
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $setting = Setting::current();
        $validated = $request->validated();
        $obsoleteImages = [];

        foreach (self::IMAGE_FIELDS as $field) {
            $uploadedImage = $validated[$field] ?? null;
            $shouldRemove = (bool) ($validated['remove_'.$field] ?? false);

            if ($uploadedImage instanceof UploadedFile) {
                $obsoleteImages[] = $setting->{$field};
                $validated[$field] = $uploadedImage->store('settings', 'public');
            } elseif ($shouldRemove) {
                $obsoleteImages[] = $setting->{$field};
                $validated[$field] = null;
            } else {
                unset($validated[$field]);
            }

            unset($validated['remove_'.$field]);
        }

        $setting->fill([
            ...$validated,
            'force_update' => (bool) ($validated['force_update'] ?? false),
            'maintenance_mode' => (bool) ($validated['maintenance_mode'] ?? false),
        ])->save();

        $obsoleteImages = array_filter($obsoleteImages);
        if ($obsoleteImages !== []) {
            Storage::disk('public')->delete($obsoleteImages);
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('status', __('admin.app_settings.saved'));
    }
}
