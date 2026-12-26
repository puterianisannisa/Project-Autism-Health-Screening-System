@extends('lab.layout')


@section('content')
    @php
        $items = $sessions ?? ($screenings ?? collect());
        $totalCount = $items->count();
        $completedCount = $items->where('completion_status', 'completed')->count();
        $draftCount = $items->where('completion_status','!=','completed')->count();
    @endphp

    {{-- Hero Card --}}
    <div class="rounded-3xl bg-gradient-to-r from-sage-100 via-sage-50 to-sun-100 border border-sage-200 p-6 mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
        <div class="space-y-2 max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-white/90 text-forest-800 border border-sage-200">
                <span class="w-2 h-2 rounded-full bg-forest-700"></span>
                M-CHAT-R 
            </span>
            <h2 class="text-xl font-bold text-forest-900">
                Get to know your child’s early developmental cues
            </h2>
            <p class="text-sm text-slate-600 leading-relaxed">
                M-CHAT-R is a 20-question screening check-in designed for early awareness. Save a draft whenever you need, submit all 20 answers for automatic scoring, and review clear results anytime.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ url('/screening/create') }}"
               class="inline-flex items-center gap-2 rounded-2xl bg-forest-800 hover:bg-forest-700 text-sun-300 font-semibold text-sm px-5 py-3 shadow-sm transition">
                <span>Start Screening</span>
                <span>→</span>
            </a>
        </div>
    </div>

    {{-- Kad Ringkasan 3 Kolum --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="rounded-2xl bg-white border border-sage-200 p-4">
            <div class="text-xs font-medium text-slate-500">Total Sessions</div>
            <div class="text-2xl font-bold text-forest-900 mt-1">{{ $totalCount }}</div>
        </div>

        <div class="rounded-2xl bg-white border border-sage-200 p-4">
            <div class="text-xs font-medium text-slate-500">Completed & Scored</div>
            <div class="text-2xl font-bold text-forest-800 mt-1">{{ $completedCount }}</div>
        </div>

        <div class="rounded-2xl bg-white border border-sage-200 p-4">
            <div class="text-xs font-medium text-slate-500">Saved Drafts</div>
            <div class="text-2xl font-bold text-sun-500 mt-1">{{ $draftCount }}</div>
        </div>
    </div>

    {{-- Senarai Sesi --}}
    <div class="rounded-3xl bg-white border border-sage-200 overflow-hidden shadow-xs">
        <div class="px-6 py-4 border-b border-sage-100 flex items-center justify-between">
            <h3 class="font-bold text-forest-900 text-sm uppercase tracking-wider">Screening Records</h3>
            <span class="text-xs text-slate-500">{{ $totalCount }} {{ \Illuminate\Support\Str::plural('record', $totalCount) }}</span>
        </div>

        @if($totalCount === 0)
            <div class="p-10 text-center space-y-3">
                <div class="text-base font-semibold text-forest-900">No screening sessions yet</div>
                <p class="text-sm text-slate-500 max-w-md mx-auto">
                    Begin a new M-CHAT-R screening session to record responses, save drafts, and compute risk scores.
                </p>
                <div class="pt-2">
                    <a href="{{ url('/screening/create') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-forest-800 hover:bg-forest-700 text-white text-sm font-semibold px-4 py-2.5 transition">
                        + Create First Session
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-sage-50 text-forest-900 border-b border-sage-200 text-xs uppercase tracking-wider">
                            <th class="py-3.5 px-5 font-semibold">Session</th>
                            <th class="py-3.5 px-5 font-semibold">Status</th>
                            <th class="py-3.5 px-5 font-semibold">Score</th>
                            <th class="py-3.5 px-5 font-semibold">Risk Level</th>
                            <th class="py-3.5 px-5 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sage-100">
                        @foreach($items as $session)
                            @php
                                $sid = $session->screening_id ?? $session->id;
                                $status = $session->completion_status ?? 'in_progress';
                                $score = $session->total_score ?? '-';
                                $risk = strtolower((string) ($session->risk_level ?? ''));
                            @endphp
                            <tr class="hover:bg-sage-50/60 transition">
                                <td class="py-3.5 px-5 font-semibold text-forest-900">
                                    #{{ $sid }}
                                    @if($session->created_at)
                                        <div class="text-xs font-normal text-slate-400">
                                            {{ $session->created_at->format('d M Y, h:i A') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5">
                                    @if($status === 'completed')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-sage-100 text-forest-800">
                                            Completed
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-sun-100 text-forest-900">
                                            Draft / In Progress
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 font-bold text-forest-900">
                                    {{ $status === 'completed' ? $score : '—' }}
                                </td>

                                <td class="py-3.5 px-5">
                                    @if($status !== 'completed' || empty($risk))
                                        <span class="text-xs text-slate-400">Pending</span>
                                    @elseif(str_contains($risk, 'high'))
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            {{ ucfirst($risk) }}
                                        </span>
                                    @elseif(in_array($risk,['medium','moderate']))
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-sun-100 text-amber-800">
                                            {{ ucfirst($risk) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-sage-100 text-forest-800">
                                            {{ ucfirst($risk) }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ url('/screening/' . $sid) }}"
                                           class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-sage-100 hover:bg-sage-200 text-forest-900 transition">
                                            View
                                        </a>
                                        @if($status !== 'completed')
                                            <a href="{{ url('/screening/' . $sid . '/edit') }}"class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-sun-100 hover:bg-sun-300/70 text-forest-900 transition">
                                            Continue Screening
                                        </a>
                                        @endif
                                        <form action="{{ url('/screening/' . $sid) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Remove screening session #{{ $sid }}?');">
                                            @csrf <input type="hidden" name="_child" value="{{ session('child_id') }}">
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 hover:bg-red-100 text-red-700 transition">
                                                {{ $status==='completed'?'Archive':'Delete' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
