@extends('lab.layout')
@section('title', 'Start a screening')
@section('content')
    <h1>Start M-CHAT-R Screening</h1>
    <form method="POST" action="{{ route('screening.store') }}" novalidate>
        @csrf

        @foreach ($questions as $question)
            <fieldset>
                <legend>{{ $question->q_no }}. {{ $question->q_text }}</legend>

                <label>
                    <input type="radio" name="answers[{{ $question->q_no }}]" value="1"
                        {{ old("answers.{$question->q_no}") === '1' ? 'checked' : '' }}>
                    Yes
                </label>

                <label>
                    <input type="radio" name="answers[{{ $question->q_no }}]" value="0"
                        {{ old("answers.{$question->q_no}") === '0' ? 'checked' : '' }}>
                    No
                </label>

                @error("answers.{$question->q_no}")
                    <p class="error">{{ $message }}</p>
                @enderror
            </fieldset>
        @endforeach

        @error('answers')
            <p class="error">{{ $message }}</p>
        @enderror

        <p>
            <button type="submit" name="action" value="draft">Save draft</button>
            <button type="submit" name="action" value="complete">Submit & calculate score</button>
        </p>
    </form>
    <a href="{{ route('screening.index') }}">Back to screening sessions</a>
@endsection