@extends('reporting.layout')

@section('title', 'Report Notifications')

@section('content')
<div class="page-header">
    <div>
        <h1>Report Notifications</h1>
        <p class="lead">
            Automatic parent alerts triggered whenever a report for {{ $activeChild['name'] }} is updated or escalated.
        </p>
    </div>
    <div class="actions-row">
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('reporting.notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-secondary">Mark All as Read ({{ $unreadCount }})</button>
            </form>
        @endif
        <a href="{{ route('reporting.index') }}" class="btn btn-primary">&larr; Back to Reports</a>
    </div>
</div>

@if($notifications->isEmpty())
    <div class="empty-state">
        <h3>You're all caught up</h3>
        <p>
            There are no report notifications for {{ $activeChild['name'] }} right now. Whenever a report is edited or reviewer notes are added, a notification will appear here automatically.
        </p>
        <a href="{{ route('reporting.index') }}" class="btn btn-secondary">Go to Reports</a>
    </div>
@else
    <div class="notification-list">
        @foreach($notifications as $notification)
            <article @class(['notification-card', 'unread' => !$notification->is_read])>
                <div style="flex: 1 1 320px;">
                    <div class="actions-row" style="gap: 8px; margin-bottom: 6px;">
                        <span class="status-chip {{ $notification->is_read ? 'done' : 'missed' }}">
                            {{ $notification->is_read ? 'Read' : 'Unread' }}
                        </span>
                        <span class="muted">{{ $notification->created_at->format('d M Y, g:i A') }}</span>
                    </div>
                    <h3>{{ $notification->title }}</h3>
                    <p style="margin: 4px 0 0; color: var(--text-secondary);">{{ $notification->message }}</p>
                </div>

                <div class="actions-row" style="gap: 8px;">
                    @if($notification->report)
                        <a href="{{ route('reporting.show', $notification->report) }}" class="btn btn-secondary btn-sm">View Report &rarr;</a>
                    @endif

                    <form method="POST" action="{{ route('reporting.notifications.toggle', $notification) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-ghost btn-sm">
                            {{ $notification->is_read ? 'Mark Unread' : 'Mark Read' }}
                        </button>
                    </form>

                    <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        data-delete-action="{{ route('reporting.notifications.destroy', $notification) }}"
                        data-delete-label="this notification">
                        Delete
                    </button>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
