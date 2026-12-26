<section class="space-y-5">
<h2 class="text-xl font-bold">Checklist report · {{ today()->format('j M Y') }}</h2>
@if($due->isEmpty())
<article class="rounded-2xl bg-white p-6">Nothing scheduled today.
<a class="font-semibold text-forest" href="{{ route('daily-routines.index',['view'=>'plan']) }}">Build a schedule →</a></article>
@endif
<div class="grid md:grid-cols-2 gap-5">
@foreach($due->isEmpty() ? [] : [['Completed',$complete,'bg-emerald-50'],['Still to do',$pending,'bg-amber-50']] as [$label,$items,$colour])
<article class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
<div class="{{ $colour }} px-6 py-4">
<h3 class="font-semibold">{{ $label }}</h3>
<p class="font-bold text-2xl">{{ $items->count() }} of {{ $due->count() }} <span class="text-base">{{ $due->count()?'· '.round(100*$items->count()/$due->count()).'%':'' }}</span></p>
</div>
<ul class="px-6 py-3 divide-y">@forelse($items as $item)
<li class="py-3">{{ substr($item->scheduled_time,0,5) }} · {{ $item->title }}
@if(!$item->is_completed && now()->gt(today()->setTimeFromTimeString($item->scheduled_time)->addMinutes($item->duration_minutes)))<span class="text-amber-800"> · Overdue</span>@endif</li>
@empty<li class="py-3 text-slate-500">{{ !$due->count()?'Nothing scheduled today.':($label==='Completed'?'No completions yet.':'All done for today!') }}</li>@endforelse</ul>
</article>
@endforeach
</div>
<div class="grid md:grid-cols-2 gap-5">
<article class="rounded-2xl bg-white p-6">
<h3 class="font-bold">This week</h3>
<div class="flex justify-between gap-2 mt-5">
@foreach($week as [$day,$rate,$count,$scheduled])
<div class="text-center flex-1 text-xs"><strong>{{ $rate===null?'—':$rate.'%' }}</strong>
<div class="mx-auto h-24 w-5 bg-slate-100 rounded-full my-2 flex items-end"><div class="rounded-full w-full bg-forest" style="height:{{ $rate??0 }}%"></div></div>{{ $day }}<br>{{ $scheduled?$count.'/'.$scheduled:'—' }}</div>
@endforeach</div></article>
<article class="rounded-2xl bg-white p-6">
<h3 class="font-bold">{{ today()->format('F Y') }} · month to date</h3>
<div class="flex flex-wrap gap-5 items-center mt-5">
<div class="w-32 h-32 rounded-full grid place-items-center" style="background:conic-gradient(#23745a {{ $total?360*$done/$total:0 }}deg,#ffb69a 0 {{ $total?360*($done+$missed->count())/$total:0 }}deg,#e2e8f0 0)">
<strong class="w-24 h-24 bg-white grid place-items-center rounded-full text-xl">{{ $total?round(100*$done/$total).'%':'—' }}</strong></div>
<div><p>{{ $done }} completed</p><p>{{ $missed->count() }} missed</p><p>{{ $pending->count() }} pending</p></div>
</div></article></div>
<article class="rounded-2xl bg-white p-6"><h3 class="font-bold">Missed activities this month</h3>
<p class="text-sm text-slate-600">Unfinished tasks count as missed after midnight. Tracking begins when you schedule each activity.</p>
@forelse($missed as $log)<p class="mt-3">{{ $log->routine_date }} · {{ $log->title }}</p>@empty<p class="mt-3">No missed activities recorded.</p>@endforelse
</article>
</section>
