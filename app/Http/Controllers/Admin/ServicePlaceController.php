<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServicePlaceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServicePlaceRequest;
use App\Models\ServicePlace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServicePlaceController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'nullable', Rule::enum(ServicePlaceType::class)],
            'status' => ['sometimes', 'nullable', Rule::in(['active', 'inactive'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);
        $type = ServicePlaceType::tryFrom($validated['type'] ?? '');
        $status = $validated['status'] ?? null;
        $search = trim($validated['search'] ?? '');

        $places = ServicePlace::query()
            ->when($type !== null, fn ($query) => $query->ofType($type))
            ->when($status !== null, fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($query) => $query
                    ->where('name_ar', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('address', 'like', $like));
            })
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.service-places.index', [
            'places' => $places,
            'type' => $type,
            'status' => $status,
            'search' => $search,
            'types' => ServicePlaceType::cases(),
            'total' => ServicePlace::query()->count(),
            'typeCounts' => ServicePlace::query()->toBase()
                ->selectRaw('type, count(*) as total')
                ->groupBy('type')
                ->pluck('total', 'type'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new ServicePlace([
            'type' => ServicePlaceType::tryFrom($request->string('type')->toString()),
        ]));
    }

    public function store(ServicePlaceRequest $request): RedirectResponse
    {
        ServicePlace::query()->create($request->attributesToSave());

        return $this->redirectToIndex();
    }

    public function edit(ServicePlace $servicePlace): View
    {
        return $this->form($servicePlace);
    }

    public function update(ServicePlaceRequest $request, ServicePlace $servicePlace): RedirectResponse
    {
        $servicePlace->update($request->attributesToSave());

        return $this->redirectToIndex();
    }

    public function toggleStatus(ServicePlace $servicePlace): RedirectResponse
    {
        $servicePlace->update(['is_active' => ! $servicePlace->is_active]);

        return redirect()->back()->with('status', __($servicePlace->is_active
            ? 'admin.service_places.activated'
            : 'admin.service_places.deactivated', ['name' => $servicePlace->{'name_'.app()->getLocale()}]));
    }

    public function destroy(ServicePlace $servicePlace): RedirectResponse
    {
        $servicePlace->delete();

        return redirect()->back()->with('status', __('admin.service_places.deleted'));
    }

    private function form(ServicePlace $place): View
    {
        return view('admin.service-places.form', [
            'place' => $place,
            'types' => ServicePlaceType::cases(),
        ]);
    }

    private function redirectToIndex(): RedirectResponse
    {
        return redirect()->route('admin.service-places.index')->with('status', __('admin.service_places.saved'));
    }
}
