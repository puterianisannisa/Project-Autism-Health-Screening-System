@extends('lab.layout')
@section('subtitle', 'M-CHAT-R screening summary, risk level, and recorded responses')

@section('header_actions')
    <a href="{{ route('screening.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-sage-100 hover:bg-sage-200 text-forest-900 text-xs font-semibold px-3.5 py-2 transition">
        <span>← Back to Sessions</span>
    </a>

    <a href="{{ route('screening.edit', $session) }}"
       class="inline-flex items-center gap-2 rounded-xl bg-sun-100 hover:bg-sun-300/80 text-forest-900 text-xs font-semibold px-3.5 py-2 border border-sun-300 transition">
        <span>Edit Screening</span>
    </a>
@endsection

@section('content')
    {{-- Hero Summary Card --}}
    <div class="rounded-3xl bg-gradient-to-r from-sage-100 via-sage-50 to-sun-100 border border-sage-200 p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-white/90 text-forest-800 border border-sage-200">
                        <span class="w-2 h-2 rounded-full bg-forest-700"></span>
                        Session #{{ $session->screening_id }}
                    </span>

                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/90 text-forest-900 border border-sage-200">
                        Status: {{ ucfirst(str_replace('_', ' ', $session->completion_status ?? 'draft')) }}
                    </span>

                    @if($session->screening_date)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sun-100 text-forest-900 border border-sun-300/70">
                            Date: {{ optional($session->screening_date)->format('Y-m-d') }}
                        </span>
                    @endif
                </div>

                <h2 class="text-xl font-bold text-forest-900">
                    M-CHAT-R Screening Result (#{{ $session->screening_id }})
                </h2>
                <p class="text-sm text-slate-600">
                    Screening Date: <strong>{{ optional($session->screening_date)->format('Y-m-d') ?? '—' }}</strong>
                    &bull; Recorded Responses: <strong>{{ $session->responses->count() }}/20</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
            @if (($session->completion_status ?? 'in_progress')!=='completed')
                <a href="{{ route('screening.edit', $session) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-forest-800 hover:bg-forest-700 text-sun-300 text-xs font-semibold px-4 py-2.5 shadow-sm transition">
                    <span>Continue Screening</span>
                </a>
            @endif

                <form method="POST" action="{{ route('screening.destroy', $session) }}"
                      onsubmit="return confirm('Remove screening #{{ $session->screening_id }}?');">
                    @csrf <input type="hidden" name="_child" value="{{ session('child_id') }}">
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold px-4 py-2.5 transition cursor-pointer">
                        <span>{{ $session->completion_status==='completed'?'Archive':'Delete' }} this screening</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

{{-- Score, Risk & Completion Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="rounded-2xl bg-white border border-sage-200 p-5">
            <div class="text-xs font-medium text-slate-500">Total Score</div>
            <div class="text-2xl font-bold text-forest-900 mt-1">
                {{ $session->total_score ?? 0 }} <span class="text-sm font-semibold text-slate-400">/ 20</span>
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-sage-200 p-5">
            <div class="text-xs font-medium text-slate-500">Risk Level</div>
            <div class="mt-2">
               @if(empty($session->risk_level))
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sun-100 text-forest-900">
                    Pending (Draft)
                </span>

                @elseif(str_contains(strtolower((string) $session->risk_level), 'high'))
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                        {{ $session->risk_level }}
                    </span>
                @elseif(str_contains(strtolower((string) $session->risk_level), 'mod'))
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sun-100 text-amber-800">
                    {{ $session->risk_level }}
             </span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sage-100 text-forest-800">
                    {{ $session->risk_level }}
                </span>
    @endif
            </div>
        </div>

        <div class="rounded-2xl bg-white border border-sage-200 p-5">
            <div class="text-xs font-medium text-slate-500">Session Status</div>
            <div class="text-lg font-bold text-forest-800 mt-1">
                {{ ucfirst(str_replace('_', ' ', $session->completion_status ?? 'draft')) }}
            </div>
            <div class="text-xs text-slate-400 mt-0.5">{{ $session->responses->count() }} of 20 items answered</div>
        </div>
    </div>

    {{-- Recorded Responses List --}}
    <div class="rounded-3xl bg-white border border-sage-200 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-sage-100 flex items-center justify-between">
            <h3 class="font-bold text-forest-900 text-sm uppercase tracking-wider">
                Recorded Responses ({{ $session->responses->count() }}/20)
            </h3>
            <span class="text-xs text-slate-500">Ordered by Q1–Q20</span>
        </div>

        @if($session->responses->count() === 0)
            <div class="p-8 text-center text-sm text-slate-500">
                No responses recorded yet.
            </div>
        @else
            <ul class="divide-y divide-sage-100">
        @foreach ($session->responses->sortBy('q_no') as $resp)
            <li class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-sage-50/60 transition">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl bg-sage-100 text-forest-900 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                    Q{{ $resp->q_no }}
                    </span>
                    <div class="text-sm text-forest-900 leading-relaxed">
                        <span class="font-semibold">Q{{ $resp->q_no }}:</span>
                        {{ str_replace('?(', '? (', optional($resp->question)->q_text ?? '') }}
                    </div>
             </div>

                <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-bold shrink-0 self-start sm:self-center {{ (bool) $resp->answer ? 'bg-forest-800 text-sun-300' : 'bg-sage-100 text-forest-900' }}">
                    {{ (bool) $resp->answer ? 'Yes' : 'No' }}
                </span>
            </li>
    @endforeach
        </ul>
        @endif
    </div>

    {{-- Bottom Navigation --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('screening.index') }}"
           class="inline-flex items-center gap-2 text-sm font-semibold text-forest-800 hover:text-forest-900 transition">
            <span>← Back</span>
        </a>

        @if(($session->completion_status ?? 'in_progress') !== 'completed')
        <a href="{{ route('screening.edit', $session) }}"class="inline-flex items-center gap-2 rounded-xl bg-forest-800 hover:bg-forest-700 text-sun-300 text-xs font-semibold px-4 py-2.5 transition">
        <span>Continue screening</span>
        </a>
        @endif
    </div>
@endsection
