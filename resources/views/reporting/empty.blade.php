@extends('reporting.layout')

@section('title', 'Overview')

@section('content')
<section class="sheet">
    <div class="empty-quiet">
        <h1>No child profiles yet</h1>
        <p>Load sample data to try the Reporting module.</p>
        <form method="POST" action="{{ route('reporting.demo-reset') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Load Sample Data</button>
        </form>
    </div>
</section>
@endsection
