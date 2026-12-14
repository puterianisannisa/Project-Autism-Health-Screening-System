@extends('lab.layout')
@section('title', 'Edit Screening #' . $session->screening_id)
@section('content')
    <h1>Edit M-CHAT-R Screening (#{{ $session->screening_id }})</h1>
    <p>Status: {{ $session->completion_status }}</p>

    <form method="POST" action="{{ route('screening.update', $session) }}" novalidate>
        @csrf
        @method('PUT')

        @foreach ($questions as $question)
            @php
                $savedVal = old("answers.{$question->q_no}", $existingAnswers[$question->q_no] ?? null);
            @endphp

            <fieldset>
                <legend>{{ $question->q_no }}. {{ $question->q_text }}</legend>

                <label>
                    <input type="radio" name="answers[{{ $question->q_no }}]" value="1"
                        {{ (string) $savedVal === '1' || $savedVal === true ? 'checked' : '' }}>
                    Yes
                </label>

                <label>
                    <input type="radio" name="answers[{{ $question->q_no }}]" value="0"
                        {{ (string) $savedVal === '0' || $savedVal === false ? 'checked' : '' }}>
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
            <button type="submit" name="action" value="complete">Save changes & calculate score</button>
        </p>
    </form>

    <a href="{{ route('screening.show', $session) }}">Cancel</a>
@endsection