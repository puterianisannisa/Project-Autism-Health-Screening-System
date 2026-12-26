@extends('reporting.layout')
@section('title',request()->routeIs('notifications')?'Notifications':'Reports & Analytics')
@push('styles')
<style>
.content-container > .sheet,.content-container > article{margin-bottom:22px}
.content-container article p,.content-container details p{margin:10px 0;overflow-wrap:anywhere}
.content-container article a{font-weight:600;margin-right:12px}
.content-container summary{cursor:pointer;font-weight:700}
.content-container textarea{display:block;width:100%;min-height:100px;padding:12px;border:1px solid var(--rule-strong);border-radius:10px;font:inherit}
.content-container .report-row{grid-template-columns:auto 1fr auto}
.content-container .section-head{flex-wrap:wrap;gap:14px}
@media print{.content-container form,.no-print{display:none!important}.sheet{break-inside:avoid}.content-container .flat-list{max-height:none!important;overflow:visible!important}}
</style>
@endpush
@section('content')
@if(request()->routeIs('notifications'))
<h1 class="tools" style="margin-bottom:20px">Notifications</h1>
<article class="sheet sheet-pad">
@forelse($events as $key=>[$text,$url])
<p style="padding:10px 0;border-bottom:1px solid var(--rule-strong)">{{ $unread->has($key)?'● New · ':'' }}<a href="{{ $url }}">{{ $text }} →</a></p>
@empty No updates yet. @endforelse
@if($unread->count())<form method="post" action="{{ route('notifications.read') }}">@csrf<input type="hidden" name="_child" value="{{ $child->id }}"><button class="btn btn-primary">Mark all read</button></form>@endif
</article>
@else
@if(request()->routeIs('reporting.history'))
<div class="section-head">
    <h1>Report history</h1>
    <a class="btn btn-secondary" href="{{ route('reporting.index') }}">Back to overview →</a>
</div>
<p class="muted">{{ $child->child_name }} · {{ $history->count() }} saved {{ $history->count()===1?'report':'reports' }} · Most recent first</p>
<form class="section-head" method="get" action="{{ route('reporting.history') }}">
    <label>Likelihood
        <select name="risk" style="padding:10px;border:1px solid #abcac1;border-radius:9px">
            <option value="">All results</option>
            @foreach(['Low','Moderate','High'] as $level)
                <option @selected(request('risk')===$level)>{{ $level }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn btn-primary">Filter reports</button>
</form>
@include('reporting.screening-list',['history'=>in_array(request('risk'),['Low','Moderate','High'],true)?$history->where('risk_level',request('risk')):$history])
@else
<div class="section-head"><h1>{{ $child->child_name }}’s reports</h1>
@if(!$latest)<a class="btn btn-primary" href="{{ route('screening.create') }}">Start screening →</a>
@else<a class="btn btn-secondary" href="{{ route('reporting.history') }}">Report history →</a>@endif</div>
@if(session('status'))<p>{{ session('status') }}</p>@endif



@if($current)
@php($tone=strtolower($current->risk_level))
<section class="sheet sheet-accent-{{ $tone }}">
    <div class="sheet-pad focal-stage">
        <div>
            <div class="focal-meta">
                <span class="traffic-badge {{ $tone }}"><span class="dot"></span>{{ $current->risk_level }} likelihood</span>
                <span>Report #{{ $current->id }} · {{ $screen->screening_date->format('j M Y') }} · {{ $child->ageLabel($screen->screening_date) }} at screening</span>
            </div>
            <h1>{{ match($tone){'high'=>'An evaluation is recommended','moderate'=>'A follow-up can clarify the result',default=>'A reassuring screening result'} }}</h1>
            <div class="focal-next {{ $tone }}">
                <strong>{{ $tone==='low'?'If you’re still unsure':'Recommended next step' }}</strong>
                <p>{{ App\Models\Report::nextStepGuidanceForRisk($current->risk_level) }}</p>
            </div>
            <div class="actions-row no-print">
                <a class="btn btn-primary" href="{{ route('navigator.page',['screen'=>$current->screening_id]) }}">Smart Navigator →</a>
                <a class="btn btn-secondary" href="#documents">Notes & uploads</a>
                <button class="btn btn-text" type="button" onclick="window.print()">Print / Save PDF</button>
            </div>
        </div>
        @include('reporting._risk_gauge',['score'=>$current->total_score,'riskLevel'=>$current->risk_level])
    </div>
    <div class="sheet-band sheet-band-subtle">
    <details open><summary>How to interpret the score</summary>
@foreach(['Low'=>['0–2','Few responses raised concerns. No follow-up interview is usually needed. If your child is under two, screen again at age two. Discuss any concerns with a clinician.'],'Moderate'=>['3–7','Some answers need clarification. Ask a clinician for the M-CHAT-R Follow-Up interview. If two or more items remain elevated, seek prompt referral for evaluation and early intervention.'],'High'=>['8–20','Several responses raised concerns. Seek prompt referral for diagnostic evaluation and early intervention. The follow-up interview can be skipped.']] as $level=>[$range,$explanation])
<p style="display:flex;flex-wrap:wrap;align-items:baseline;gap:8px 14px"><span style="flex:none;min-width:145px" class="traffic-badge {{ strtolower($level) }}"><span class="dot"></span>{{ $level }} · {{ $range }}</span><span style="flex:1 1 260px">{{ $explanation }}</span></p>
@endforeach
<p class="muted">A screening result is not a diagnosis. <a href="https://www.mchatscreen.com/mchat-rf/scoring/">M-CHAT-R/F scoring guidance</a></p></details>
<details><summary>Response breakdown</summary>
@foreach($screen->responses->sortBy('q_no') as $answer)<p>{{ $answer->q_no }}. {{ str_replace('?(', '? (', $answer->question->q_text) }} <strong>{{ $answer->answer?'Yes':'No' }}</strong></p>@endforeach</details>
    </div>
</section>
@endif
@include('reporting.activity')

<article class="sheet sheet-pad"><h2>Routine history</h2>
<details><summary>Completion history · {{ $logs->whereNotNull('completed_at')->count() }} recorded</summary>
@foreach($logs->whereNotNull('completed_at') as $log)<p>{{ $log->routine_date }} · {{ $log->title }}</p>@endforeach</details>
<a href="{{ route('daily-routines.index') }}">View routines →</a></article>
<article class="sheet sheet-pad"><h2>Smart Next Step Navigator</h2>
@if($journal)<p><a href="{{ route('navigator.page',['page'=>'history','screen'=>$journal->screening_id]) }}">Sharing history</a> <a href="{{ route('navigator.page',['page'=>'feedback','screen'=>$journal->screening_id]) }}">Clinic feedback</a></p>@endif
@if($journal)
<p>{{ $journal->entries->count() }}/14 observation days recorded for this screening · {{ $journal->entries->where('concern',true)->count() }} days with a concern</p>
@if($journal->entries->count())
@php($journalStats=$journal->journalSummary())
@foreach($journalStats['weeks'] as $week=>$stats)
<p><strong>Week {{ $week }}</strong> · {{ $stats['days'] }} days · {{ $stats['responses'] }} responses · {{ $stats['uncertain'] }} uncertain</p>
@endforeach
@foreach($journalStats['rows'] as $name=>$counts)<p>{{ $name }} · {{ $counts['Yes'] }} yes · {{ $counts['No'] }} no · {{ $counts['No opportunity'] }} no opportunity</p>@endforeach
<a href="{{ route('navigator.page',['page'=>'journal','screen'=>$current->screening_id]) }}">View journal →</a>
@endif
@foreach(collect($journal->requests??[])->whereNotNull('reply')->whereNull('revoked') as $share)
<p>Simulated feedback · {{ config('navigator.places.'.$share['clinic'].'.0') }} · {{ $share['reply']['appointment'] }}</p>
@endforeach
@else<p>No observation programme linked yet.</p>@endif
</article>
@if($current)
<article class="sheet sheet-pad" id="documents"><h2>Notes and documents</h2>
<p>{{ $current->notes }}</p>
@foreach($files as $file)<a href="{{ route('reporting.file',$file->id) }}">Attachment {{ $loop->iteration }} · {{ $file->created_at }}</a>@endforeach
<form method="post" action="{{ route('reporting.update',$current->id) }}" enctype="multipart/form-data">@csrf
<label>Parent notes<textarea name="notes" maxlength="3000">{{ old('notes',$current->notes) }}</textarea></label>
<p><label>Supporting file · PDF, JPG or PNG, up to 5 MB <input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg"></label></p>
<p>Uploads are attached to the report. They do not change screening scores.</p>
<button class="btn btn-primary">Upload / update report</button> <button type="button" class="btn btn-secondary" onclick="window.print()">Print / Save PDF</button></form></article>
@endif
@endif
@endif
@endsection
