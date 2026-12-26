@extends('lab.layout')

@section('title', 'Start a screening')
@section('subtitle', '20-item M-CHAT-R developmental screening questionnaire')

@section('header_actions')
    <a href="{{ route('screening.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-sage-100 hover:bg-sage-200 text-forest-900 text-xs font-semibold px-3.5 py-2 transition">
        <span>← Back to Sessions</span>
    </a>
@endsection

@section('content')
    @php
        $totalQuestions = $questions->count();
        $initialAnswered = collect(old('answers', []))->filter(fn($val) => $val !== null && $val !== '')->count();
    @endphp

    {{-- Top Summary & Live Progress Bar --}}
    <div class="rounded-3xl bg-gradient-to-r from-sage-100 via-sage-50 to-sun-100 border border-sage-200 p-6 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
            <div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-white/90 text-forest-800 border border-sage-200 mb-2">
                    <span class="w-2 h-2 rounded-full bg-forest-700"></span>
                    M-CHAT-R • New Screening Session
                </span>
                <h2 class="text-xl font-bold text-forest-900">Start M-CHAT-R Screening</h2>
                <p class="text-sm text-slate-600 mt-0.5">
                    Select <strong>Yes</strong> or <strong>No</strong> for each item based on typical observed behaviour.
                </p>
            </div>

            <div class="rounded-2xl bg-white/90 border border-sage-200 px-4 py-3 shrink-0 text-left md:text-right">
                <div class="text-xs font-medium text-slate-500">Answered Progress</div>
                <div class="text-lg font-bold text-forest-900">
                    <span id="answeredCount">{{ $initialAnswered }}</span> / {{ $totalQuestions }}
                </div>
            </div>
        </div>

        <div class="w-full h-2.5 rounded-full bg-white/80 overflow-hidden border border-sage-200/80">
            <div id="progressBar"
                 class="h-full bg-forest-700 transition-all duration-300 rounded-full"
                 style="width: {{ $totalQuestions > 0 ? round(($initialAnswered / $totalQuestions) * 100) : 0 }}%"></div>
        </div>
    </div>

    @error('answers')
        <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
            {{ $message }}
        </div>
    @enderror

    <form method="POST" action="{{ route('screening.store') }}" novalidate class="space-y-4">
        @csrf <input type="hidden" name="_child" value="{{ session('child_id') }}">

        @foreach ($questions as $question)
            @php
                $qNo = $question->q_no;
                $oldVal = old("answers.{$qNo}");
                $hasError = $errors->has("answers.{$qNo}");
            @endphp

            <fieldset class="question-card rounded-2xl bg-white border {{ $hasError ? 'border-red-300 ring-2 ring-red-100' : 'border-sage-200' }} p-5 shadow-2xs transition">
                <div class="flex items-start gap-3.5 mb-4">
                    <span class="w-8 h-8 rounded-xl bg-sage-100 text-forest-900 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                        {{ $qNo }}
                    </span>
                    <legend class="text-sm sm:text-base font-semibold text-forest-900 leading-relaxed">
                        {{ str_replace('?(', '? (', $question->q_text) }}
                    </legend>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:max-w-xs sm:ml-11">
                    <label class="cursor-pointer select-none">
                        <input type="radio"
                               name="answers[{{ $qNo }}]"
                               value="1"
                               class="sr-only peer answer-radio"
                               {{ $oldVal === '1' ? 'checked' : '' }}>
                        <div class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl border border-sage-200 bg-sage-50/60 text-forest-900 text-sm font-semibold transition peer-checked:bg-forest-800 peer-checked:text-sun-300 peer-checked:border-forest-800 hover:bg-sage-100">
                            <span>Yes</span>
                        </div>
                    </label>

                    <label class="cursor-pointer select-none">
                        <input type="radio"
                               name="answers[{{ $qNo }}]"
                               value="0"
                               class="sr-only peer answer-radio"
                               {{ $oldVal === '0' ? 'checked' : '' }}>
                        <div class="flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl border border-sage-200 bg-sage-50/60 text-forest-900 text-sm font-semibold transition peer-checked:bg-forest-800 peer-checked:text-sun-300 peer-checked:border-forest-800 hover:bg-sage-100">
                            <span>No</span>
                        </div>
                    </label>
                </div>

                @error("answers.{$qNo}")
                    <p class="mt-2.5 sm:ml-11 text-xs font-medium text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </fieldset>
        @endforeach

        {{-- Action Bar --}}
        <div class="sticky bottom-3 z-10 rounded-2xl bg-white/95 backdrop-blur border border-sage-200 p-4 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-6">
            <a href="{{ route('screening.index') }}"
               class="text-sm font-semibold text-forest-800 hover:text-forest-900 transition">
                ← Back
            </a>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit"
                        name="action"
                        value="draft"
                        class="rounded-xl bg-sun-100 hover:bg-sun-300/80 text-forest-900 font-semibold text-sm px-4 py-2.5 border border-sun-300 transition cursor-pointer">
                    Save draft
                </button>

                <button type="submit"
                        id="submitBtn"
                        name="action"
                        value="submit"
                        class="{{$initialAnswered === $totalQuestions && $totalQuestions > 0?'iniline-flex' : 'hidden'}}items-center justify-center rounded-xl bg-forest-800 hover:bg-forest-700 text-sun-300 font-semibold text-sm px-5 py-2.5 shadow-sm transition cursor-pointer">
                    Submit
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const total = @json($totalQuestions ?? 20);
        const countEl = document.getElementById('answeredCount');
        const barEl = document.getElementById('progressBar');
        const submitBtn = document.getElementById('submitBtn');

        function updateProgress() {
            const checkedQuestions = new Set();
            document.querySelectorAll('.answer-radio:checked').forEach(function (radio) {
                checkedQuestions.add(radio.name);
            });

            const answered = checkedQuestions.size;

            if (countEl) {
                countEl.textContent = answered;
            }

            if (barEl && total > 0) {
                barEl.style.width = Math.round((answered / total) * 100) + '%';
            }

            if (submitBtn) {
                submitBtn.style.display = (answered === total && total > 0) ? 'inline-flex' : 'none';
            }
        }

        updateProgress();

        document.querySelectorAll('.answer-radio').forEach(function (radio) {
            radio.addEventListener('change', updateProgress);
        });
    });
</script>
@endpush
