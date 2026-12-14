@extends('lab.layout')
@section('title', 'Screening #' . $session->screening_id)
@section('content')
    <h1>M-CHAT-R Screening Result (#{{ $session->screening_id }})</h1>

    <p>Screening Date: {{ optional($session->screening_date)->format('Y-m-d') }}</p>
    <p>Status: {{ $session->completion_status }}</p>
    <p>Total Score: {{ $session->total_score }} / 20</p>
    <p>Risk Level: {{ $session->risk_level ?? 'Pending (Draft)' }}</p>

    <h2>Recorded Responses ({{ $session->responses->count() }}/20)</h2>
    <ul>
        @forelse ($session->responses->sortBy('q_no') as $resp)
            <li>
                <strong>Q{{ $resp->q_no }}:</strong> {{ optional($resp->question)->q_text }}
                — <strong>{{ $resp->answer ? 'Yes' : 'No' }}</strong>
            </li>
        @empty
            <li>No responses recorded yet.</li>
        @endforelse
    </ul>

    <p><a href="{{ route('screening.edit', $session) }}">Edit this screening</a></p>

    <form method="POST" action="{{ route('screening.destroy', $session) }}">
        @csrf
        @method('DELETE')
        <button type="submit">Delete this screening</button>
    </form>

    <p><a href="{{ route('screening.index') }}">Back to screening sessions</a></p>
@endsection