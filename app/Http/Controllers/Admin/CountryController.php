<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CountryRequest;
use App\Models\Country;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CountryController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['active', 'inactive'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $status = $validated['status'] ?? null;
        $search = trim($validated['search'] ?? '');

        $countries = Country::query()
            ->when($status !== null, fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($query) => $query
                    ->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('phone_code', 'like', $like));
            })
            ->orderBy('name_'.app()->getLocale())
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.countries.index', [
            'countries' => $countries,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'all' => Country::query()->count(),
                'active' => Country::query()->active()->count(),
                'inactive' => Country::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.countries.form', ['country' => new Country(['is_active' => true])]);
    }

    public function store(CountryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Country::query()->create([
            ...$validated,
            'logo' => $request->file('logo')->store('countries', 'public'),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return $this->redirectToIndex(__('admin.countries.saved'));
    }

    public function edit(Country $country): View
    {
        return view('admin.countries.form', ['country' => $country]);
    }

    public function update(CountryRequest $request, Country $country): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['phone_code'] !== $country->phone_code && $country->isInUse()) {
            throw ValidationException::withMessages([
                'phone_code' => __('admin.countries.phone_code_in_use'),
            ]);
        }

        $attributes = [
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        if ($request->hasFile('logo')) {
            $previousLogo = $country->logo;
            $attributes['logo'] = $request->file('logo')->store('countries', 'public');
        } else {
            unset($attributes['logo']);
        }

        $country->update($attributes);

        if (isset($previousLogo) && $previousLogo !== $country->logo) {
            Storage::disk('public')->delete($previousLogo);
        }

        return $this->redirectToIndex(__('admin.countries.saved'));
    }

    public function toggleStatus(Country $country): RedirectResponse
    {
        $country->update(['is_active' => ! $country->is_active]);

        return redirect()->back()->with('status', __($country->is_active
            ? 'admin.countries.activated'
            : 'admin.countries.deactivated', ['name' => $country->{'name_'.app()->getLocale()}]));
    }

    public function destroy(Country $country): RedirectResponse
    {
        if ($country->isInUse()) {
            throw ValidationException::withMessages([
                'country' => __('admin.countries.in_use'),
            ]);
        }

        $country->delete();

        if ($country->logo !== null) {
            Storage::disk('public')->delete($country->logo);
        }

        return redirect()->back()->with('status', __('admin.countries.deleted'));
    }

    private function redirectToIndex(string $message): RedirectResponse
    {
        return redirect()->route('admin.countries.index')->with('status', $message);
    }
}
