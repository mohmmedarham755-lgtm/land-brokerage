@extends(auth()->user()->isAdmin() ? 'admin.layouts.app' : (auth()->user()->isStaff() ? 'staff.layouts.app' : 'customer.layouts.app'))

@section('title', __('ui.notifications'))

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1 fw-semibold" style="color: #123C32;">
                <i class="fas fa-bell me-2 text-warning"></i>
                {{ __('ui.notifications') }}
            </h2>
            <p class="text-muted small mb-0">{{ __('ui.notifications_subtitle') }}</p>
        </div>
        <div>
            @if ($unreadCount > 0)
                <a href="{{ route('notifications.mark-all', ['locale' => app()->getLocale()]) }}"
                   class="btn btn-sm btn-outline-secondary">
                    {{ __('ui.mark_all_as_read', ['count' => $unreadCount]) }}
                </a>
            @endif
        </div>
    </div>

    @if ($notifications->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                <h3 class="h5 text-muted">{{ __('ui.no_notifications') }}</h3>
                <p class="text-muted small">{{ __('ui.notifications_empty_description') }}</p>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('ui.notification_type') }}</th>
                            <th scope="col">{{ __('ui.notification_title') }}</th>
                            <th scope="col">{{ __('ui.notification_message') }}</th>
                            <th scope="col">{{ __('ui.notification_date') }}</th>
                            <th scope="col" class="text-end">{{ __('ui.notification_status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notifications as $notification)
                            <tr class="{{ $notification->isRead() ? 'table-light' : '' }} animate__animated">
                                <td>
                                    <span class="badge bg-{{ $notification->type === 'inquiry.new' || $notification->type === 'site_visit.requested' || $notification->type === 'buy_request.new' || $notification->type === 'sell_request.new' ? 'warning' : ($notification->type === 'payment.status_changed' || $notification->type === 'commission.status_changed' ? 'info' : 'secondary') }} small">
                                        {{ ucfirst(str_replace('_', ' ', $notification->type)) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold {{ $notification->isRead() ? 'text-muted' : '' }}">
                                        {{ $notification->title() }}
                                    </div>
                                </td>
                                <td>
                                    <div class="{{ $notification->isRead() ? 'text-muted' : '' }} small">
                                        {{ $notification->message() ?? __('ui.no_message') }}
                                    </div>
                                </td>
                                <td>
                                    <div class="small text-muted">
                                        {{ $notification->created_at?->format('M d, Y · H:i') }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    @if ($notification->isRead())
                                        <span class="badge bg-success small">{{ __('ui.read') }}</span>
                                    @else
                                        <form action="{{ route('notifications.mark', ['locale' => app()->getLocale(), 'notification' => $notification->id]) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('{{ __('ui.confirm_mark_read') }}');">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-primary">
                                                {{ __('ui.mark_read') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $notifications->appends(request()->query())->links() }}
        </div>
    @endif
</div>

@push('scripts')
<script>
    function updateUnreadCount() {
        fetch('{{ route('notifications.unread-count', ['locale' => app()->getLocale()]) }}')
            .then(response => response.json())
            .then(data => {
                const badge = document.getElementById('unread-count-badge');
                if (badge) {
                    badge.textContent = data.unread_count;
                    badge.style.display = data.unread_count > 0 ? 'inline-block' : 'none';
                }
            });
    }

    setInterval(updateUnreadCount, 60000);
</script>
@endpush
