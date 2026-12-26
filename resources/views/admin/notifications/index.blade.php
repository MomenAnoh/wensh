@extends('admin.layout')

@section('page', 'notifications')
@section('title', __('admin.notifications.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.notifications.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.notifications.description') }}</p>
            </div>
            @if($counts['unread'] > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button class="btn btn-light-outline" type="submit"><i class="bi bi-check-all me-1" aria-hidden="true"></i>{{ __('admin.notifications.read_all') }}</button>
                </form>
            @endif
        </div>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <div class="card overflow-hidden">
            <div class="card-header">
                <nav class="d-flex flex-wrap gap-2" aria-label="{{ __('admin.notifications.title') }}">
                    <a href="{{ route('admin.notifications.index') }}" class="filter-chip {{ $onlyUnread ? '' : 'active' }}">{{ __('admin.all') }} <span class="filter-count">{{ number_format($counts['all']) }}</span></a>
                    <a href="{{ route('admin.notifications.index', ['unread' => 1]) }}" class="filter-chip {{ $onlyUnread ? 'active' : '' }}">{{ __('admin.notifications.unread') }} <span class="filter-count">{{ number_format($counts['unread']) }}</span></a>
                </nav>
            </div>
            @include('admin.notifications.items')
            @if($notifications->hasPages())<div class="card-footer">{{ $notifications->onEachSide(1)->links('admin.partials.pagination') }}</div>@endif
        </div>
    </div>
</main>
@endsection
