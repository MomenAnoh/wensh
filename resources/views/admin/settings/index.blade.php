@extends('admin.layout')

@section('title', __('admin.app_settings.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.app_settings.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.app_settings.description') }}</p>
            </div>
        </div>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <section class="card mb-4" aria-labelledby="branding-heading">
                <div class="card-header"><h2 id="branding-heading" class="h5 mb-0"><i class="bi bi-palette me-2"></i>{{ __('admin.app_settings.branding') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        @foreach(['app_name_en', 'app_name_ar'] as $field)
                            <div class="col-md-5">
                                <label class="form-label" for="{{ $field }}">{{ __('admin.app_settings.fields.'.$field) }}</label>
                                <input id="{{ $field }}" class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}" maxlength="255" @if($field === 'app_name_ar') dir="rtl" @endif>
                            </div>
                        @endforeach
                        <div class="col-md-2">
                            <label class="form-label" for="primary_color">{{ __('admin.app_settings.fields.primary_color') }}</label>
                            <input id="primary_color" type="color" class="form-control form-control-color w-100 @error('primary_color') is-invalid @enderror" name="primary_color" value="{{ old('primary_color', $setting->primary_color ?? '#2563eb') }}">
                        </div>
                    </div>

                    <div class="row g-4">
                        @foreach([
                            'logo' => ['hint' => 'logo_hint', 'preview_class' => 'settings-preview-logo'],
                            'splash_screen' => ['hint' => 'splash_hint', 'preview_class' => 'settings-preview-splash'],
                        ] as $field => $options)
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <label class="form-label fw-semibold" for="{{ $field }}">{{ __('admin.app_settings.fields.'.$field) }}</label>
                                    <div class="d-flex align-items-center justify-content-center bg-body-tertiary rounded mb-3 {{ $options['preview_class'] }}">
                                        @if($setting->{$field})
                                            <img src="{{ Storage::disk('public')->url($setting->{$field}) }}" alt="{{ __('admin.app_settings.current_image') }}" class="img-fluid rounded" style="max-height: {{ $field === 'logo' ? '120px' : '260px' }};" data-preview-for="{{ $field }}">
                                        @else
                                            <img src="" alt="" class="img-fluid rounded d-none" style="max-height: {{ $field === 'logo' ? '120px' : '260px' }};" data-preview-for="{{ $field }}">
                                            <span class="text-muted small py-5" data-preview-empty="{{ $field }}">{{ __('admin.app_settings.no_image') }}</span>
                                        @endif
                                    </div>
                                    <input id="{{ $field }}" type="file" class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" accept="image/png,image/jpeg,image/webp" data-preview-input="{{ $field }}">
                                    <div class="form-text">{{ __('admin.app_settings.'.$options['hint']) }}</div>
                                    @if($setting->{$field})
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" value="1" id="remove_{{ $field }}" name="remove_{{ $field }}" @checked(old('remove_'.$field))>
                                            <label class="form-check-label text-danger" for="remove_{{ $field }}">{{ __('admin.app_settings.remove_image') }}</label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="card mb-4" aria-labelledby="pricing-heading">
                <div class="card-header"><h2 id="pricing-heading" class="h5 mb-0"><i class="bi bi-cash-coin me-2"></i>{{ __('admin.app_settings.pricing') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="app_fee">{{ __('admin.app_settings.fields.app_fee') }}</label>
                            <input id="app_fee" type="number" step="0.01" min="0" max="100" class="form-control @error('app_fee') is-invalid @enderror" name="app_fee" value="{{ old('app_fee', $setting->app_fee) }}" required>
                            <div class="form-text">{{ __('admin.app_settings.app_fee_hint') }}</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="km_price">{{ __('admin.app_settings.fields.km_price') }}</label>
                            <input id="km_price" type="number" step="0.01" min="0" class="form-control @error('km_price') is-invalid @enderror" name="km_price" value="{{ old('km_price', $setting->km_price) }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="cancel_fee">{{ __('admin.app_settings.fields.cancel_fee') }}</label>
                            <input id="cancel_fee" type="number" step="0.01" min="0" class="form-control @error('cancel_fee') is-invalid @enderror" name="cancel_fee" value="{{ old('cancel_fee', $setting->cancel_fee) }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="min_allowed_time_for_cancel">{{ __('admin.app_settings.fields.min_allowed_time_for_cancel') }}</label>
                            <input id="min_allowed_time_for_cancel" type="number" step="1" min="0" class="form-control @error('min_allowed_time_for_cancel') is-invalid @enderror" name="min_allowed_time_for_cancel" value="{{ old('min_allowed_time_for_cancel', $setting->min_allowed_time_for_cancel) }}" required>
                            <div class="form-text">{{ __('admin.app_settings.cancel_time_hint') }}</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mb-4" aria-labelledby="contact-heading">
                <div class="card-header"><h2 id="contact-heading" class="h5 mb-0"><i class="bi bi-headset me-2"></i>{{ __('admin.app_settings.contact') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach(['support_phone' => 'tel', 'support_email' => 'email', 'whatsapp_number' => 'tel'] as $field => $type)
                            <div class="col-md-4">
                                <label class="form-label" for="{{ $field }}">{{ __('admin.app_settings.fields.'.$field) }}</label>
                                <input id="{{ $field }}" type="{{ $type }}" dir="ltr" class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}">
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="card mb-4" aria-labelledby="versions-heading">
                <div class="card-header"><h2 id="versions-heading" class="h5 mb-0"><i class="bi bi-phone me-2"></i>{{ __('admin.app_settings.app_versions') }}</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach(['android_store_url', 'ios_store_url'] as $field)
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $field }}">{{ __('admin.app_settings.fields.'.$field) }}</label>
                                <input id="{{ $field }}" type="url" dir="ltr" class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}" placeholder="https://">
                            </div>
                        @endforeach
                        @foreach(['min_android_version', 'min_ios_version'] as $field)
                            <div class="col-md-6">
                                <label class="form-label" for="{{ $field }}">{{ __('admin.app_settings.fields.'.$field) }}</label>
                                <input id="{{ $field }}" dir="ltr" class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" value="{{ old($field, $setting->{$field}) }}" placeholder="1.0.0" maxlength="20">
                            </div>
                        @endforeach
                        @foreach(['force_update' => 'force_update_hint', 'maintenance_mode' => 'maintenance_hint'] as $field => $hint)
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="{{ $field }}" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="{{ $field }}" name="{{ $field }}" value="1" @checked(old($field, $setting->{$field}))>
                                    <label class="form-check-label fw-semibold" for="{{ $field }}">{{ __('admin.app_settings.fields.'.$field) }}</label>
                                </div>
                                <div class="form-text">{{ __('admin.app_settings.'.$hint) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="d-flex justify-content-end mb-4">
                <button class="btn btn-primary px-4" type="submit"><i class="bi bi-check2-circle me-1"></i>{{ __('admin.app_settings.save') }}</button>
            </div>
        </form>
    </div>
</main>

<script>
    document.querySelectorAll('[data-preview-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const field = input.dataset.previewInput;
            const preview = document.querySelector(`[data-preview-for="${field}"]`);
            const emptyLabel = document.querySelector(`[data-preview-empty="${field}"]`);
            const [file] = input.files;

            if (!file || !preview) {
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
            emptyLabel?.classList.add('d-none');
        });
    });
</script>
@endsection
