@extends('lab.layout')
@section('title', 'Screening Sessions')
@section('content')
    <h1>M-CHAT-R Screening Sessions</h1>
    <p><a href="{{ route('screening.create') }}">Start a new screening</a></p>

    <ul>
        @forelse ($sessions as $session)
            <li>
                <a href="{{ route('screening.show', $session) }}">
                    Session #{{ $session->screening_id }} — {{ optional($session->screening_date)->format('Y-m-d') }}
                    ({{ $session->completion_status }} | Score: {{ $session->total_score }}/20 | Risk: {{ $session->risk_level ?? 'Pending' }})
                </a>
                | <a href="{{ route('screening.edit', $session) }}">Edit</a>
            </li>
        @empty
            <li>No screening sessions yet. Start your first one!</li>
        @endforelse
    </ul>
@endsection