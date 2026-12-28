@extends('admin.layout')

@section('title', __('admin.orders.details_title', ['id' => $order->id]).' · '.__('admin.brand'))

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
@endpush

@section('content')
@php
    $statusTones = ['pending' => 'warning', 'pending_for_payed' => 'warning', 'accepted' => 'info', 'in_way' => 'primary', 'pending_user_completion' => 'warning', 'completed' => 'success', 'cancelled' => 'danger'];
    $offerTones = ['pending' => 'warning', 'pending_for_payed' => 'warning', 'accepted' => 'success', 'rejected' => 'danger', 'pending_user_completion' => 'warning', 'completed' => 'success'];
    $currency = __('admin.orders.currency');
    $money = fn ($value): string => number_format((float) $value, 2).' '.$currency;
    $isScheduled = $order->type === 'scheduled';
    $scheduledTime = $order->scheduled_time ? \Illuminate\Support\Carbon::parse($order->scheduled_time)->format('h:i A') : null;
    $scheduledAt = $order->scheduled_day ? $order->scheduled_day->copy()->setTimeFromTimeString($order->scheduled_time ?? '00:00:00') : null;
    $percent = fn ($value): string => rtrim(rtrim(number_format((float) $value, 2), '0'), '.').'%';
@endphp
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4">
        {{-- Header --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="back-link"><i class="bi bi-arrow-right" aria-hidden="true"></i>{{ __('admin.orders.back') }}</a>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <h1 class="h3 mb-0">{{ __('admin.orders.details_title', ['id' => $order->id]) }}</h1>
                    <span class="status-pill tone-{{ $statusTones[$order->status->value] ?? 'neutral' }}">{{ __('admin.orders.statuses.'.$order->status->value) }}</span>
                    @if($isScheduled)
                        <span class="status-pill tone-info"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('admin.orders.types.scheduled') }}</span>
                    @else
                        <span class="status-pill tone-neutral"><i class="bi bi-lightning-charge" aria-hidden="true"></i>{{ __('admin.orders.types.normal') }}</span>
                    @endif
                </div>
                <p class="text-muted mb-0 mt-1">{{ __('admin.orders.created_at') }}: {{ $order->created_at->format('Y-m-d h:i A') }}</p>
            </div>
        </div>

        @if($isScheduled)
            <div class="schedule-banner mb-4">
                <div class="schedule-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></div>
                <div>
                    <div class="fw-bold">{{ __('admin.orders.scheduled_for', ['date' => $order->scheduled_day?->translatedFormat('l j F Y'), 'time' => $scheduledTime]) }}</div>
                    <small class="text-muted">{{ $scheduledAt?->diffForHumans() }}</small>
                </div>
            </div>
        @endif

        <div class="row g-4 mb-4">
            {{-- Map --}}
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-map"></i></span>{{ __('admin.orders.map') }}</h2>
                        <div class="d-flex gap-2">
                            <span class="route-stat"><i class="bi bi-signpost-split" aria-hidden="true"></i><span data-route-distance>—</span></span>
                            <span class="route-stat"><i class="bi bi-stopwatch" aria-hidden="true"></i><span data-route-duration>—</span></span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="order-map" class="order-map" dir="ltr"
                             data-from-lat="{{ $order->from_latitude }}" data-from-lng="{{ $order->from_longitude }}"
                             data-to-lat="{{ $order->to_latitude }}" data-to-lng="{{ $order->to_longitude }}"
                             data-from-label="{{ __('admin.orders.from') }}" data-to-label="{{ __('admin.orders.to') }}"
                             data-km-template="{{ __('admin.orders.km', ['value' => '__VALUE__']) }}"
                             data-min-template="{{ __('admin.orders.minutes', ['value' => '__VALUE__']) }}"></div>
                        <div class="route-fallback-note d-none" data-route-fallback><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('admin.orders.straight_line') }}</div>
                        <div class="route-addresses">
                            <div class="route-address">
                                <span class="route-marker marker-from" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                                <div class="min-w-0">
                                    <small class="text-muted">{{ __('admin.orders.from') }}</small>
                                    <div class="fw-semibold">{{ $order->from_address ?: '—' }}</div>
                                    <small class="text-muted" dir="ltr">{{ $order->from_latitude }}, {{ $order->from_longitude }}</small>
                                </div>
                            </div>
                            <div class="route-address">
                                <span class="route-marker marker-to" aria-hidden="true"><i class="bi bi-flag-fill"></i></span>
                                <div class="min-w-0">
                                    <small class="text-muted">{{ __('admin.orders.to') }}</small>
                                    <div class="fw-semibold">{{ $order->to_address ?: '—' }}</div>
                                    <small class="text-muted" dir="ltr">{{ $order->to_latitude }}, {{ $order->to_longitude }}</small>
                                </div>
                            </div>
                            <a class="btn btn-sm btn-light-outline align-self-center" target="_blank" rel="noopener"
                               href="https://www.google.com/maps/dir/?api=1&origin={{ $order->from_latitude }},{{ $order->from_longitude }}&destination={{ $order->to_latitude }},{{ $order->to_longitude }}">
                                <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>{{ __('admin.orders.open_in_maps') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="col-xl-4 d-flex flex-column gap-4">
                <div class="card">
                    <div class="card-header"><h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-person"></i></span>{{ __('admin.orders.customer') }}</h2></div>
                    <div class="card-body">
                        <div class="fw-bold mb-1">{{ $order->user?->name ?? '—' }}</div>
                        @if($order->user?->phone)
                            <div class="small text-muted"><i class="bi bi-telephone me-1" aria-hidden="true"></i><span dir="ltr">{{ $order->user->phone_code }} {{ $order->user->phone }}</span></div>
                        @endif
                        @if($order->user?->email)
                            <div class="small text-muted"><i class="bi bi-envelope me-1" aria-hidden="true"></i>{{ $order->user->email }}</div>
                        @endif
                    </div>
                </div>

                <div class="card flex-grow-1">
                    <div class="card-header"><h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-list-check"></i></span>{{ __('admin.orders.details') }}</h2></div>
                    <div class="card-body">
                        <dl class="detail-list mb-0">
                            <div><dt>{{ __('admin.orders.car_type') }}</dt><dd>{{ $order->carType?->{'name_'.app()->getLocale()} ?? '—' }}</dd></div>
                            <div><dt>{{ __('admin.orders.schedule') }}</dt><dd>{{ $isScheduled ? $order->scheduled_day?->format('Y-m-d').' · '.$scheduledTime : __('admin.orders.immediate') }}</dd></div>
                            <div><dt>{{ __('admin.orders.payment_method') }}</dt><dd>{{ __('admin.orders.payment_methods.'.$order->payment_methods) }}</dd></div>
                            <div><dt>{{ __('admin.orders.suggested_price') }}</dt><dd>{{ $order->suggested_price !== null ? $money($order->suggested_price) : '—' }}</dd></div>
                            <div><dt>{{ __('admin.orders.customer_price') }}</dt><dd>{{ $money($order->price) }}</dd></div>
                            <div><dt>{{ __('admin.orders.app_fee') }}</dt><dd>{{ $percent($order->app_fee) }}</dd></div>
                            @if((float) $order->discount > 0)
                                <div><dt>{{ __('admin.orders.discount') }}</dt><dd>{{ $money($order->discount) }}</dd></div>
                            @endif
                            <div class="detail-total"><dt>{{ __('admin.orders.driver_price') }}</dt><dd>{{ $money($order->driver_price) }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        {{-- Offers --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>{{ __('admin.orders.offers_timeline') }}</h2>
                <span class="text-muted small">{{ __('admin.orders.offers_count', ['count' => $order->offers->count()]) }}</span>
            </div>
            <div class="card-body">
                @if($acceptedOffer)
                    <div class="accepted-offer mb-4">
                        <div class="d-flex align-items-center gap-2 mb-1"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><strong>{{ __('admin.orders.accepted_offer') }}</strong></div>
                        <div>
                            {{ $acceptedOffer->made_from === App\Enums\UserTypes::Wensh ? ($acceptedOffer->wensh?->full_name ?? __('admin.orders.unknown_driver')) : ($acceptedOffer->user?->name ?? __('admin.orders.made_by_customer')) }}
                            · <strong>{{ $money($acceptedOffer->driver_price) }}</strong>
                            · <span class="text-muted">{{ $acceptedOffer->updated_at->format('Y-m-d h:i A') }}</span>
                        </div>
                    </div>
                @else
                    <p class="text-muted small mb-4"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>{{ __('admin.orders.no_accepted_offer') }}</p>
                @endif

                @forelse($order->offers as $offer)
                    @php($isDriverOffer = $offer->made_from === App\Enums\UserTypes::Wensh)
                    <div class="offer-item {{ in_array($offer->status, App\Enums\OfferStatus::winning(), true) ? 'is-accepted' : '' }}">
                        <div class="offer-avatar {{ $isDriverOffer ? 'is-driver' : 'is-customer' }}" aria-hidden="true">
                            <i class="bi {{ $isDriverOffer ? 'bi-truck' : 'bi-person' }}"></i>
                        </div>
                        <div class="offer-body">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <strong>{{ $isDriverOffer ? ($offer->wensh?->full_name ?? __('admin.orders.unknown_driver')) : ($offer->user?->name ?? __('admin.orders.made_by_customer')) }}</strong>
                                <span class="offer-role">{{ $isDriverOffer ? __('admin.orders.made_by_driver') : __('admin.orders.made_by_customer') }}</span>
                                <span class="status-pill tone-{{ $offerTones[$offer->status->value] ?? 'neutral' }}">{{ __('admin.orders.offer_statuses.'.$offer->status->value) }}</span>
                            </div>
                            <div class="small text-muted mt-1">
                                {{ $offer->created_at->format('Y-m-d h:i A') }} · {{ $offer->created_at->diffForHumans() }}
                                @if($isDriverOffer && $offer->wensh?->truck_plate_number) · {{ $offer->wensh->truck_plate_number }}@endif
                            </div>
                        </div>
                        <dl class="offer-prices">
                            <div><dt>{{ __('admin.orders.offer_price') }}</dt><dd>{{ $money($offer->price) }}</dd></div>
                            <div><dt>{{ __('admin.orders.offer_fees') }}</dt><dd>{{ $percent($offer->fees) }}</dd></div>
                            <div class="is-total"><dt>{{ __('admin.orders.offer_total') }}</dt><dd>{{ $money($offer->driver_price) }}</dd></div>
                        </dl>
                    </div>
                @empty
                    <div class="empty-state"><div class="empty-icon"><i class="bi bi-chat-square-text" aria-hidden="true"></i></div>{{ __('admin.orders.no_offers') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
    <script>
        (() => {
            const mapElement = document.getElementById('order-map');
            if (!mapElement || typeof L === 'undefined') {
                return;
            }

            const from = [Number(mapElement.dataset.fromLat), Number(mapElement.dataset.fromLng)];
            const to = [Number(mapElement.dataset.toLat), Number(mapElement.dataset.toLng)];
            const navy = '#1d3461';
            const fill = (template, value) => template.replace('__VALUE__', value);

            const map = L.map(mapElement, { scrollWheelZoom: false, zoomControl: true });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);

            const pin = (className, icon) => L.divIcon({
                className: '',
                html: `<span class="map-pin ${className}"><i class="bi ${icon}"></i></span>`,
                iconSize: [36, 36],
                iconAnchor: [18, 34],
            });

            L.marker(from, { icon: pin('pin-from', 'bi-geo-alt-fill') }).addTo(map).bindTooltip(mapElement.dataset.fromLabel);
            L.marker(to, { icon: pin('pin-to', 'bi-flag-fill') }).addTo(map).bindTooltip(mapElement.dataset.toLabel);
            map.fitBounds(L.latLngBounds([from, to]), { padding: [48, 48] });

            const showStats = (meters, seconds) => {
                document.querySelector('[data-route-distance]').textContent = fill(mapElement.dataset.kmTemplate, (meters / 1000).toFixed(1));
                if (seconds !== null) {
                    document.querySelector('[data-route-duration]').textContent = fill(mapElement.dataset.minTemplate, Math.max(1, Math.round(seconds / 60)));
                }
            };

            const drawStraightLine = () => {
                L.polyline([from, to], { color: navy, weight: 4, dashArray: '8 10', opacity: 0.8 }).addTo(map);
                document.querySelector('[data-route-fallback]').classList.remove('d-none');
                showStats(map.distance(from, to), null);
            };

            const routeUrl = `https://router.project-osrm.org/route/v1/driving/${from[1]},${from[0]};${to[1]},${to[0]}?overview=full&geometries=geojson`;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 8000);

            fetch(routeUrl, { signal: controller.signal })
                .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
                .then((data) => {
                    const route = data.routes?.[0];
                    if (!route) {
                        throw new Error('no route');
                    }
                    const path = route.geometry.coordinates.map(([lng, lat]) => [lat, lng]);
                    L.polyline(path, { color: '#ffffff', weight: 9, opacity: 0.9 }).addTo(map);
                    const line = L.polyline(path, { color: navy, weight: 5, opacity: 0.95 }).addTo(map);
                    map.fitBounds(line.getBounds(), { padding: [48, 48] });
                    showStats(route.distance, route.duration);
                })
                .catch(drawStraightLine)
                .finally(() => clearTimeout(timeout));
        })();
    </script>
@endpush
