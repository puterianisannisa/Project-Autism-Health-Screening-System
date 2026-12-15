@extends('reporting.layout')

@section('title', 'Report Notifications')

@section('content')
<div class="doc-top-bar">
    <div>
        <span class="kicker">Parent Alerts</span>
        <h1>Report Notifications</h1>
        <p class="lead">Automatic alerts whenever a report for {{ $activeChild->full_name }} is updated or escalated.</p>
    </div>
    <div class="actions-row">
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('reporting.notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Mark All Read ({{ $unreadCount }})</button>
            </form>
        @endif
        <a href="{{ route('reporting.index') }}" class="btn btn-text btn-sm">&larr; Results Visualizer</a>
    </div>
</div>

<section class="sheet" aria-label="Notifications list">
    @forelse($notifications as $notification)
        <article @class(['notif-row', 'unread' => !$notification->is_read])>
            <div style="flex: 1 1 320px;">
                <div class="focal-meta" style="margin-bottom: 4px;">
                    <span class="signal {{ $notification->is_read ? 'done' : 'high' }}" style="font-size: 0.78rem;">
                        <span class="dot" aria-hidden="true"></span>
                        {{ $notification->is_read ? 'Read' : 'Unread' }}
                    </span>
                    <span>{{ $notification->created_at->format('d M Y, g:i A') }}</span>
                </div>
                <h3>{{ $notification->title }}</h3>
                <p class="secondary" style="margin: 4px 0 0;">{{ $notification->message }}</p>
            </div>

            <div class="actions-row" style="gap: 4px;">
                @if($notification->report)
                    <a href="{{ route('reporting.show', $notification->report) }}" class="btn btn-secondary btn-sm">Open Report</a>
                @endif

                <form method="POST" action="{{ route('reporting.notifications.toggle', $notification) }}" class="inline-form">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-text btn-sm">
                        {{ $notification->is_read ? 'Mark Unread' : 'Mark Read' }}
                    </button>
                </form>

                <form method="POST" action="{{ route('reporting.notifications.destroy', $notification) }}" class="inline-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-text btn-sm">Delete</button>
                </form>
            </div>
        </article>
    @empty
        <div class="empty-quiet">
            <h3>You're all caught up</h3>
            <p>
                No report notifications for {{ $activeChild->full_name }} right now. Editing any report will automatically log an alert here.
            </p>
            <a href="{{ route('reporting.index') }}" class="btn btn-secondary">Back to Results Visualizer</a>
        </div>
    @endforelse

    @if($notifications->hasPages())
        <nav class="pagination-bar" aria-label="Notifications pagination">
            <span class="muted">Page {{ $notifications->currentPage() }} of {{ $notifications->lastPage() }}</span>
            <div class="actions-row">
                @if($notifications->previousPageUrl())
                    <a href="{{ $notifications->previousPageUrl() }}" class="btn btn-secondary btn-sm">&larr; Previous</a>
                @endif
                @if($notifications->nextPageUrl())
                    <a href="{{ $notifications->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next &rarr;</a>
                @endif
            </div>
        </nav>
    @endif
</section>
@endsection
