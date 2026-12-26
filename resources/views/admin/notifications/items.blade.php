@forelse($notifications as $notification)
    @php
        $kind = $notification->data['kind'] ?? '';
        $appearance = \App\Notifications\AdminAlert::appearance($kind);
        $details = array_map(fn ($value) => (string) $value, $notification->data['details'] ?? []);
    @endphp
    <form method="POST" action="{{ route('admin.notifications.open', $notification->id) }}">
        @csrf
        <button type="submit" class="notification-item {{ $notification->read_at === null ? 'is-unread' : '' }}">
            <span class="notification-icon tone-{{ $appearance['tone'] }}" aria-hidden="true"><i class="bi {{ $appearance['icon'] }}"></i></span>
            <span class="notification-body">
                <span class="notification-title">{{ __('admin.notifications.kinds.'.$kind.'.title') }}</span>
                <span class="notification-text">{{ __('admin.notifications.kinds.'.$kind.'.body', $details) }}</span>
                <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
            </span>
            @if($notification->read_at === null)<span class="notification-dot"><span class="visually-hidden">{{ __('admin.notifications.unread') }}</span></span>@endif
        </button>
    </form>
@empty
    <div class="empty-state">
        <div class="empty-icon"><i class="bi bi-bell-slash" aria-hidden="true"></i></div>
        {{ __('admin.notifications.empty') }}
    </div>
@endforelse
