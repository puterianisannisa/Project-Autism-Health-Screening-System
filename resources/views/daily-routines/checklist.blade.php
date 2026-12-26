<section id="my-routines-list" class="space-y-5">
    <div class="rounded-3xl bg-forest-dark text-white p-6 flex flex-wrap items-center justify-between gap-5">
        <div class="grow">
            <p class="text-emerald-100 text-sm">{{ today()->format('l, j F') }}</p>
            @if($due->isNotEmpty())
                <h2 class="text-2xl font-bold my-2">{{ $complete->count() }} of {{ $due->count() }} routines completed</h2>
                <progress aria-label="Daily completion" class="w-full h-3 accent-amber-300" max="{{ $due->count() }}" value="{{ $complete->count() }}"></progress>
                <p class="text-sm mt-2">{{ $pending->isEmpty() ? 'All done for today. Enjoy the rest of your day!' : 'Take it one activity at a time.' }}</p>
            @else
                <h2 class="font-bold text-xl my-2">Nothing scheduled today.</h2>
                @if($routines->contains(fn($task)=>$task->is_active && $task->startsLater()))
                    <p>Your new activities start tomorrow.</p>
                @endif
            @endif
        </div>
        <a class="bg-white rounded-xl text-forest-dark px-4 py-3 font-semibold" href="{{ route('daily-routines.index',['view'=>'progress']) }}">View progress →</a>
    </div>
    @foreach(['Still to do'=>$pending,'Completed'=>$complete] as $label=>$items)
        @continue($items->isEmpty())
        <section>
            <h2 class="text-lg font-bold mb-3">{{ $label }} · {{ $items->count() }}</h2>
            <div class="space-y-3">
                @foreach($items as $task)
                    <article @class(['animate-routine-complete' => session('just_completed_id') === $task->id, 'flex gap-4 items-start p-4 sm:p-5 rounded-2xl border','bg-white border-slate-200'=>!$task->is_completed,'bg-emerald-50 border-emerald-200'=>$task->is_completed])>
                        <form action="{{ route('daily-routines.toggle',$task) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="_child" value="{{ session('child_id') }}">
                            <input type="hidden" name="view" value="checklist">
                            <button type="submit" aria-pressed="{{ $task->is_completed?'true':'false' }}"
                                aria-label="{{ $task->title }} · {{ $task->is_completed?'Mark as pending':'Mark as completed' }}"
                                class="h-11 w-11 rounded-full border-2 border-forest font-bold hover:ring-4 hover:ring-emerald-100 {{ $task->is_completed?'bg-forest text-white':'bg-white' }}">{{ $task->is_completed?'✓':'' }}</button>
                        </form>
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap gap-2 items-center text-sm text-slate-600">
                                {{ \Carbon\Carbon::parse($task->scheduled_time)->format('g:i A') }} · {{ $task->duration_minutes }} min
                                @if($task->is_completed)<span class="font-semibold text-forest-dark">Task Completed</span>@endif
                                @if(collect($overdueAlerts)->contains('id',$task->id))
                                    <span class="rounded-full bg-amber-100 text-amber-900 px-3 py-1">Overdue</span>
                                @endif
                            </div>
                            <h3 class="font-bold text-lg {{ $task->is_completed?'text-forest-dark':'' }}">{{ $task->title }}</h3>
                            @if($task->notes)
                                <details class="text-sm mt-1"><summary class="cursor-pointer text-forest font-semibold">Task details</summary>
                                    <p class="mt-2 whitespace-pre-line">{{ $task->notes }}</p>
                                </details>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</section>
