@extends('admin.layout')

@section('title', __('admin.content.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.content.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.content.description') }}</p>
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

        <ul class="nav nav-tabs mb-4" role="tablist">
            @foreach([App\Enums\AudienceType::User, App\Enums\AudienceType::Wensh] as $tabAudience)
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $audience === $tabAudience ? 'active' : '' }}"
                       href="{{ route('admin.content.index', ['audience' => $tabAudience->value]) }}"
                       @if($audience === $tabAudience) aria-current="page" @endif>
                        {{ __('admin.content.'.$tabAudience->value) }}
                    </a>
                </li>
            @endforeach
        </ul>

        <section class="card mb-4" aria-labelledby="pages-heading">
            <div class="card-header"><h2 id="pages-heading" class="h5 mb-0">{{ __('admin.content.pages') }}</h2></div>
            <div class="card-body">
                @foreach($pages as $page)
                    <form method="POST" action="{{ route('admin.content.page.update') }}" class="border rounded p-3 mb-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="audience" value="{{ $audience->value }}">
                        <input type="hidden" name="slug" value="{{ $page->slug }}">
                        <h3 class="h6 text-capitalize">{{ str_replace('-', ' ', $page->slug) }}</h3>
                        <div class="row g-3">
                            @foreach(['en' => 'english', 'ar' => 'arabic'] as $locale => $localeLabel)
                                @php($localeContent = $page->content[$locale] ?? [])
                                <div class="col-lg-6">
                                    <h4 class="h6">{{ __('admin.content.'.$localeLabel) }}</h4>
                                    <label class="form-label" for="page-{{ $page->id }}-{{ $locale }}-title">{{ __('admin.content.page_title') }}</label>
                                    <input id="page-{{ $page->id }}-{{ $locale }}-title" class="form-control mb-2" name="content[{{ $locale }}][title]" value="{{ old('content.'.$locale.'.title', $localeContent['title'] ?? '') }}" required maxlength="255">
                                    <label class="form-label" for="page-{{ $page->id }}-{{ $locale }}-updated">{{ __('admin.content.last_updated') }}</label>
                                    <input id="page-{{ $page->id }}-{{ $locale }}-updated" class="form-control mb-2" type="date" name="content[{{ $locale }}][last_updated]" value="{{ old('content.'.$locale.'.last_updated', $localeContent['last_updated'] ?? '') }}" required>
                                    <label class="form-label" for="page-{{ $page->id }}-{{ $locale }}-sections">{{ __('admin.content.sections_json') }}</label>
                                    <textarea id="page-{{ $page->id }}-{{ $locale }}-sections" class="form-control font-monospace" rows="8" name="content[{{ $locale }}][sections_json]" required>{{ old('content.'.$locale.'.sections_json', json_encode($localeContent['sections'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                                </div>
                            @endforeach
                        </div>
                        <button class="btn btn-primary mt-3" type="submit">{{ __('admin.content.save_page') }}</button>
                    </form>
                @endforeach
            </div>
        </section>

        <section class="card mb-4" aria-labelledby="faqs-heading">
            <div class="card-header"><h2 id="faqs-heading" class="h5 mb-0">{{ __('admin.content.faqs') }}</h2></div>
            <div class="card-body">
                @forelse($faqs as $faq)
                    <form method="POST" action="{{ route('admin.content.faqs.update', $faq) }}" class="border rounded p-3 mb-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="audience" value="{{ $audience->value }}">
                        <div class="row g-3">
                            @foreach(['en' => 'english', 'ar' => 'arabic'] as $locale => $localeLabel)
                                <div class="col-lg-6">
                                    <h3 class="h6">{{ __('admin.content.'.$localeLabel) }}</h3>
                                    <label class="form-label">{{ __('admin.content.question') }}</label>
                                    <input class="form-control mb-2" name="question[{{ $locale }}]" value="{{ old('question.'.$locale, $faq->question[$locale] ?? '') }}" required maxlength="1000">
                                    <label class="form-label">{{ __('admin.content.answer') }}</label>
                                    <textarea class="form-control" rows="3" name="answer[{{ $locale }}]" required maxlength="5000">{{ old('answer.'.$locale, $faq->answer[$locale] ?? '') }}</textarea>
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex gap-2 align-items-end mt-3">
                            <div>
                                <label class="form-label" for="faq-{{ $faq->id }}-order">{{ __('admin.content.sort_order') }}</label>
                                <input id="faq-{{ $faq->id }}-order" class="form-control" type="number" min="0" max="99999" name="sort_order" value="{{ old('sort_order', $faq->sort_order) }}" required>
                            </div>
                            <button class="btn btn-primary" type="submit">{{ __('admin.content.save_faq') }}</button>
                            <button class="btn btn-outline-danger" type="submit" form="delete-faq-{{ $faq->id }}">{{ __('admin.content.delete') }}</button>
                        </div>
                    </form>
                    <form id="delete-faq-{{ $faq->id }}" method="POST" action="{{ route('admin.content.faqs.destroy', $faq) }}" class="d-none">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="audience" value="{{ $audience->value }}">
                    </form>
                @empty
                    <p class="text-muted">{{ __('admin.content.no_faqs') }}</p>
                @endforelse

                <form method="POST" action="{{ route('admin.content.faqs.store') }}" class="border rounded p-3 mt-4">
                    @csrf
                    <input type="hidden" name="audience" value="{{ $audience->value }}">
                    <h3 class="h6">{{ __('admin.content.add_faq') }}</h3>
                    <div class="row g-3">
                        @foreach(['en' => 'english', 'ar' => 'arabic'] as $locale => $localeLabel)
                            <div class="col-lg-6">
                                <h4 class="h6">{{ __('admin.content.'.$localeLabel) }}</h4>
                                <label class="form-label">{{ __('admin.content.question') }}</label>
                                <input class="form-control mb-2" name="question[{{ $locale }}]" required maxlength="1000">
                                <label class="form-label">{{ __('admin.content.answer') }}</label>
                                <textarea class="form-control" rows="3" name="answer[{{ $locale }}]" required maxlength="5000"></textarea>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="new-faq-order">{{ __('admin.content.sort_order') }}</label>
                        <input id="new-faq-order" class="form-control mb-3" type="number" min="0" max="99999" name="sort_order" value="{{ $faqs->count() + 1 }}" required>
                        <button class="btn btn-primary" type="submit">{{ __('admin.content.add_faq') }}</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card mb-4" aria-labelledby="complaint-types-heading">
            <div class="card-header"><h2 id="complaint-types-heading" class="h5 mb-0">{{ __('admin.content.complaint_types') }}</h2></div>
            <div class="card-body">
                @forelse($complaintTypes as $complaintType)
                    <form method="POST" action="{{ route('admin.content.complaint-types.update', $complaintType) }}" class="border rounded p-3 mb-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="audience" value="{{ $audience->value }}">
                        <div class="row g-3">
                            @foreach(['en' => 'english', 'ar' => 'arabic'] as $locale => $localeLabel)
                                <div class="col-lg-6">
                                    <h3 class="h6">{{ __('admin.content.'.$localeLabel) }}</h3>
                                    <label class="form-label">{{ __('admin.content.name') }}</label>
                                    <input class="form-control mb-2" name="name[{{ $locale }}]" value="{{ old('name.'.$locale, $complaintType->name[$locale] ?? '') }}" required maxlength="255">
                                    <label class="form-label">{{ __('admin.content.description_field') }}</label>
                                    <textarea class="form-control" rows="2" name="description[{{ $locale }}]">{{ old('description.'.$locale, $complaintType->description[$locale] ?? '') }}</textarea>
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-end mt-3">
                            <div>
                                <label class="form-label" for="type-{{ $complaintType->id }}-order">{{ __('admin.content.sort_order') }}</label>
                                <input id="type-{{ $complaintType->id }}-order" class="form-control" type="number" min="0" max="99999" name="sort_order" value="{{ old('sort_order', $complaintType->sort_order) }}" required>
                            </div>
                            <div>
                                <label class="form-label d-block" for="type-{{ $complaintType->id }}-active">{{ __('admin.content.active') }}</label>
                                <input type="hidden" name="is_active" value="0">
                                <input id="type-{{ $complaintType->id }}-active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $complaintType->is_active))>
                            </div>
                            <button class="btn btn-primary" type="submit">{{ __('admin.content.save_complaint_type') }}</button>
                            <button class="btn btn-outline-danger" type="submit" form="delete-type-{{ $complaintType->id }}">{{ __('admin.content.delete') }}</button>
                        </div>
                    </form>
                    <form id="delete-type-{{ $complaintType->id }}" method="POST" action="{{ route('admin.content.complaint-types.destroy', $complaintType) }}" class="d-none">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="audience" value="{{ $audience->value }}">
                    </form>
                @empty
                    <p class="text-muted">{{ __('admin.content.no_complaint_types') }}</p>
                @endforelse

                <form method="POST" action="{{ route('admin.content.complaint-types.store') }}" class="border rounded p-3 mt-4">
                    @csrf
                    <input type="hidden" name="audience" value="{{ $audience->value }}">
                    <h3 class="h6">{{ __('admin.content.add_complaint_type') }}</h3>
                    <div class="row g-3">
                        @foreach(['en' => 'english', 'ar' => 'arabic'] as $locale => $localeLabel)
                            <div class="col-lg-6">
                                <h4 class="h6">{{ __('admin.content.'.$localeLabel) }}</h4>
                                <label class="form-label">{{ __('admin.content.name') }}</label>
                                <input class="form-control mb-2" name="name[{{ $locale }}]" required maxlength="255">
                                <label class="form-label">{{ __('admin.content.description_field') }}</label>
                                <textarea class="form-control" rows="2" name="description[{{ $locale }}]"></textarea>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-end mt-3">
                        <div>
                            <label class="form-label" for="new-type-order">{{ __('admin.content.sort_order') }}</label>
                            <input id="new-type-order" class="form-control" type="number" min="0" max="99999" name="sort_order" value="{{ $complaintTypes->count() + 1 }}" required>
                        </div>
                        <div>
                            <label class="form-label d-block" for="new-type-active">{{ __('admin.content.active') }}</label>
                            <input type="hidden" name="is_active" value="0">
                            <input id="new-type-active" class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        </div>
                        <button class="btn btn-primary" type="submit">{{ __('admin.content.add_complaint_type') }}</button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</main>
@endsection
