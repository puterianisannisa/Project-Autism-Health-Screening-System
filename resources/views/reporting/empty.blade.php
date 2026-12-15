@extends('reporting.layout')

@section('title', 'Results Visualizer & Reports')

@section('content')
<section class="sheet">
    <div class="empty-quiet">
        <span class="kicker">Getting Started</span>
        <h1>Load Sample Presentation Data</h1>
        <p>
            No child records have been seeded in this database yet. Click below to populate sample children, M-CHAT-R screenings, daily routines, and reports.
        </p>
        <form method="POST" action="{{ route('reporting.demo-reset') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Load Sample Data</button>
        </form>
    </div>
</section>
@endsection
