<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CarTypeRequest;
use App\Models\CarType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CarTypeController extends Controller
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

        $carTypes = CarType::query()
            ->withCount('orders')
            ->when($status !== null, fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($query) => $query
                    ->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like));
            })
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.car-types.index', [
            'carTypes' => $carTypes,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'all' => CarType::query()->count(),
                'active' => CarType::query()->active()->count(),
                'inactive' => CarType::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.car-types.form', ['carType' => new CarType]);
    }

    public function store(CarTypeRequest $request): RedirectResponse
    {
        CarType::query()->create($request->attributesToSave());

        return $this->redirectToIndex(__('admin.car_types.saved'));
    }

    public function edit(CarType $carType): View
    {
        return view('admin.car-types.form', ['carType' => $carType]);
    }

    public function update(CarTypeRequest $request, CarType $carType): RedirectResponse
    {
        $carType->update($request->attributesToSave());

        return $this->redirectToIndex(__('admin.car_types.saved'));
    }

    public function toggleStatus(CarType $carType): RedirectResponse
    {
        $carType->update(['is_active' => ! $carType->is_active]);

        return redirect()->back()->with('status', __($carType->is_active
            ? 'admin.car_types.activated'
            : 'admin.car_types.deactivated', ['name' => $carType->{'name_'.app()->getLocale()}]));
    }

    public function destroy(CarType $carType): RedirectResponse
    {
        if ($carType->orders()->exists()) {
            throw ValidationException::withMessages([
                'car_type' => __('admin.car_types.in_use'),
            ]);
        }

        $carType->delete();

        return redirect()->back()->with('status', __('admin.car_types.deleted'));
    }

    private function redirectToIndex(string $message): RedirectResponse
    {
        return redirect()->route('admin.car-types.index')->with('status', $message);
    }
}
