@if($page==='check-in')
<small>Day {{ $edit }} of 14 · {{ count($ids) }} questions</small>
<h1>{{ $entry?'Review your entry':'Today’s check-in' }}</h1>
<p>Think about ordinary moments with your child. If there wasn’t a chance to see something, choose “No opportunity”.</p>
<form method="post" action="{{ route('navigator.record',$edit) }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}">
@foreach($ids as $id)
@php([$topic,$prompt]=config("navigator.questions.$id"))
<section class="question"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#{{ match($topic){'Play','Imitation'=>'blocks','Communication','Understanding'=>'feedback',default=>'child'} }}"/></svg><small>{{ $loop->iteration }} · {{ $topic }} {{ in_array($id,$case->pending($edit))?'· Revisit':'' }}</small><h3>{{ $prompt }}</h3>
@foreach(['value'=>['Yes','No','No opportunity'],'confidence'=>['Low','Medium','High']] as $key=>$options)
<fieldset><legend>{{ $key==='value'?'Your observation':'Confidence in your answer (skip if no opportunity)' }}</legend>
@foreach($options as $option)
<label class="pill"><input type="radio" name="answers[{{ $id }}][{{ $key }}]" value="{{ $option }}" @required($key==='value') @checked(old("answers.$id.$key",$entry?->answers[$id][$key]??null)===$option)> {{ $option }}</label>
@endforeach</fieldset>
@endforeach</section>
@endforeach
<section><label>Notes (optional)<textarea maxlength="1000" name="note" placeholder="What was happening at the time?">{{ old('note',$entry?->note) }}</textarea></label>
<label><input type="checkbox" name="concern" value="1" @checked(old('concern',$entry?->concern))> I have a developmental concern to discuss with a professional.</label></section>
<div class="row"><button>Save observation →</button><a href="{{ $url('journal') }}">Cancel</a></div></form>
@else
<div class="spread"><h1>My journal</h1>@if($day)<button class="light" onclick="window.print()">Print summary</button>@endif</div>
@if(!$day)<section><p>No journal started for this report.</p><a href="{{ $url('overview') }}">Review next steps →</a></section>
@else
<div class="summary-grid">@include('navigator.summary')</div>
<div class="row actions">
@if(!$finished&&!$today)<a class="btn" href="{{ $url('check-in') }}">Start today’s check-in →</a>@endif
<a href="#responses">Review responses ↓</a>
<a href="{{ route('navigator.page',['screen'=>$case->screening_id,'page'=>'journal','download'=>1]) }}">Download summary</a>
<a href="{{ $url('dashboard') }}">Return to dashboard</a>
</div>
<div class="entries" id="responses"><h2>Daily responses</h2>
@foreach(range(min(14,$day),1) as $i)
@php($log=$logs->get($i))
<section><div class="spread"><h3>Day {{ $i }} · {{ \Illuminate\Support\Carbon::parse($case->started)->addDays($i-1)->format('d M Y') }}</h3>
@if($log)<div class="row"><a href="{{ route('navigator.page',['screen'=>$case->screening_id,'page'=>'check-in','day'=>$i]) }}">Edit</a>
<form method="post" action="{{ route('navigator.remove',$i) }}" onsubmit="return confirm('Delete this entry? Past days cannot be filled again.')">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}"> @method('DELETE')<button class="danger">Delete</button></form></div>
@else<span>{{ $i===$day?'Due today':'Missed' }}</span>@endif</div>
@if($log)
@foreach($log->answers as $id=>$a)<p class="line">{{ config("navigator.questions.$id.1") }} <strong>{{ $a['value'] }} {{ $a['confidence']?' · '.$a['confidence'].' confidence':'' }}</strong></p>@endforeach
@if($log->note)<p>{{ $log->note }}</p>@endif
@if($log->concern)<a href="{{ $url('support') }}">Concern recorded · Find support →</a>@endif
@endif</section>
@endforeach
</div>
@endif
@endif
