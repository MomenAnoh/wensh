@extends('admin.layout')

@php($isEditing = $place->exists)

@section('title', __($isEditing ? 'admin.service_places.edit' : 'admin.service_places.add').' · '.__('admin.brand'))

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
@endpush

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __($isEditing ? 'admin.service_places.edit' : 'admin.service_places.add') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.service_places.description') }}</p>
            </div>
            <a href="{{ route('admin.service-places.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left flip-rtl me-2"></i>{{ __('admin.service_places.back') }}</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEditing ? route('admin.service-places.update', $place) : route('admin.service-places.store') }}" class="card">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <span class="form-label d-block" id="type-label">{{ __('admin.service_places.fields.type') }}</span>
                        <div class="d-flex flex-wrap gap-2" role="radiogroup" aria-labelledby="type-label">
                            @foreach($types as $type)
                                <input id="type-{{ $type->value }}" class="btn-check" type="radio" name="type" value="{{ $type->value }}" @checked(old('type', $place->type?->value) === $type->value) required>
                                <label class="btn btn-outline-primary" for="type-{{ $type->value }}"><i class="bi {{ $type->icon() }} me-1" aria-hidden="true"></i>{{ $type->label() }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_ar">{{ __('admin.service_places.fields.name_ar') }}</label>
                        <input id="name_ar" class="form-control @error('name_ar') is-invalid @enderror" name="name_ar" value="{{ old('name_ar', $place->name_ar) }}" dir="rtl" required maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_en">{{ __('admin.service_places.fields.name_en') }}</label>
                        <input id="name_en" class="form-control @error('name_en') is-invalid @enderror" name="name_en" value="{{ old('name_en', $place->name_en) }}" dir="ltr" required maxlength="255">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">{{ __('admin.service_places.fields.address') }}</label>
                        <input id="address" class="form-control @error('address') is-invalid @enderror" name="address" value="{{ old('address', $place->address) }}" dir="auto" required maxlength="255">
                    </div>
                    <div class="col-12">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <span class="form-label d-block mb-0">{{ __('admin.service_places.location') }}</span>
                                <span class="form-text mt-0">{{ __('admin.service_places.location_hint') }}</span>
                            </div>
                            <button id="use-my-location" class="btn btn-sm btn-outline-secondary" type="button" data-error="{{ __('admin.service_places.location_error') }}"><i class="bi bi-crosshair me-1" aria-hidden="true"></i>{{ __('admin.service_places.use_my_location') }}</button>
                        </div>
                        <div id="location-error" class="text-danger small mb-2" role="alert" hidden></div>
                        <div id="place-map" class="order-map rounded" dir="ltr"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="latitude">{{ __('admin.service_places.fields.latitude') }}</label>
                        <input id="latitude" class="form-control @error('latitude') is-invalid @enderror" type="number" name="latitude" value="{{ old('latitude', $place->latitude) }}" min="-90" max="90" step="any" dir="ltr" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="longitude">{{ __('admin.service_places.fields.longitude') }}</label>
                        <input id="longitude" class="form-control @error('longitude') is-invalid @enderror" type="number" name="longitude" value="{{ old('longitude', $place->longitude) }}" min="-180" max="180" step="any" dir="ltr" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input id="is_active" class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $place->is_active))>
                            <label class="form-check-label" for="is_active">{{ __('admin.service_places.fields.is_active') }}</label>
                        </div>
                        <div class="form-text">{{ __('admin.service_places.active_hint') }}</div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary px-4" type="submit"><i class="bi bi-check2-circle me-1"></i>{{ __('admin.service_places.save') }}</button>
            </div>
        </form>
    </div>
</main>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
    <script>
        (() => {
            const mapElement = document.getElementById('place-map');
            if (!mapElement || typeof L === 'undefined') {
                return;
            }

            const latitude = document.getElementById('latitude');
            const longitude = document.getElementById('longitude');
            const locationButton = document.getElementById('use-my-location');
            const locationError = document.getElementById('location-error');
            const cairo = [30.0444, 31.2357];
            let marker = null;

            const map = L.map(mapElement, { scrollWheelZoom: false }).setView(cairo, 11);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);

            const placeMarker = (position) => {
                if (marker) {
                    marker.setLatLng(position);
                    return;
                }

                marker = L.marker(position, {
                    draggable: true,
                    icon: L.divIcon({
                        className: '',
                        html: '<span class="map-pin pin-from"><i class="bi bi-geo-alt-fill"></i></span>',
                        iconSize: [36, 36],
                        iconAnchor: [18, 34],
                    }),
                }).addTo(map);
                marker.on('dragend', () => writeFields(marker.getLatLng().wrap()));
            };

            const writeFields = ({ lat, lng }) => {
                latitude.value = lat.toFixed(7);
                longitude.value = lng.toFixed(7);
            };

            const readFields = () => {
                if (latitude.value === '' || longitude.value === '' || !latitude.validity.valid || !longitude.validity.valid) {
                    return;
                }

                const position = [Number(latitude.value), Number(longitude.value)];
                placeMarker(position);
                map.setView(position, Math.max(map.getZoom(), 15));
            };

            map.on('click', ({ latlng }) => {
                const position = latlng.wrap();
                placeMarker(position);
                writeFields(position);
            });
            latitude.addEventListener('change', readFields);
            longitude.addEventListener('change', readFields);

            locationButton.addEventListener('click', () => {
                const showError = () => {
                    locationError.textContent = locationButton.dataset.error;
                    locationError.hidden = false;
                };

                locationError.hidden = true;
                if (!navigator.geolocation) {
                    showError();
                    return;
                }

                navigator.geolocation.getCurrentPosition(({ coords }) => {
                    writeFields({ lat: coords.latitude, lng: coords.longitude });
                    readFields();
                }, showError, { enableHighAccuracy: true, timeout: 10000 });
            });

            readFields();
        })();
    </script>
@endpush
