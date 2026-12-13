@php
$nav=['overview'=>'Overview','check-in'=>'Daily check-in','journal'=>'My journal','support'=>'Find support','history'=>'Sharing history','feedback'=>'Feedback','alerts'=>'Notifications'];
$icons=['overview'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','journal'=>'M12 6Q7 3 2 5v15q5-2 10 1 5-3 10-1V5q-5-2-10 1v15','check-in'=>'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16m-11 5 2 2 4-4','support'=>'M12 22S3 14 3 10a9 9 0 1 1 18 0q0 5-9 12M9 10a3 3 0 1 0 6 0a3 3 0 1 0-6 0','alerts'=>'M3 18h18l-2-4V9a7 7 0 0 0-14 0v5z M10 21q2 2 4 0'];
$url=fn($p)=>route('navigator.page',$p);
$guide=$concern||$risk!=='Low';
$today=$logs->has($day);
$check=$finished?'journal':($day?'check-in':'overview');
$icons+=['history'=>'M3 11a9 9 0 1 1 2 7M3 5v6h6m3-4v6l4 2','feedback'=>'M3 4h18v13H9l-6 4z M7 9h10M7 13h6'];
$names=['dashboard'=>'Dashboard','report'=>'Screening report']+$nav;
@endphp
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $names[$page] }} · Smart Navigator</title><link rel="stylesheet" href="{{ asset('navigator-assets/style.css') }}"></head>
<body>
<aside>
<a class="brand" href="{{ $url('overview') }}"><svg viewBox="0 0 40 40" width="36"><circle cx="20" cy="20" r="19" fill="#126959"/><path d="M29 10L23 24 10 30 16 16Z" fill="#ffdb88"/><path d="M29 10L23 24 16 16Z" fill="white"/></svg>Smart Navigator</a>
<small>Parent space</small>
<nav>@foreach($nav as $key=>$title)
<a @class(['active'=>$page===$key]) href="{{ $url($key==='check-in'?$check:$key) }}"><svg viewBox="0 0 24 24"><path d="{{ $icons[$key] }}"/></svg>{{ $title }} @if($key==='alerts'&&$unread)<b class="count">{{ $unread }}</b>@endif</a>
@endforeach</nav>
<a class="back" href="{{ $url('dashboard') }}">← &nbsp; Back to dashboard</a>
</aside>
<main>
<header><div class="row"><span class="avatar">A</span><div><strong>Adam Tan</strong><div class="muted">24 months · Johor Bahru</div></div></div>
<div class="row"><form method="post" action="{{ route('navigator.scenario') }}">@csrf
<label>Demo <select name="scenario" onchange="this.form.submit()">@foreach(config('navigator.scenarios') as $key=>$item)<option value="{{ $key }}" @selected($key===$case->scenario)>{{ $item[0] }}</option>@endforeach</select></label><noscript><button>Load</button></noscript>
</form>
<form method="post" action="{{ route('navigator.reset') }}" onsubmit="return confirm('Reset {{ $label }}? This removes your entries, saved clinics, reminders, submissions, attachments and replies in this scenario and restores its original sample data. Other scenarios stay unchanged.')">
@csrf
<input type="hidden" name="case_id" value="{{ $case->id }}">
<button class="danger" name="confirm" value="1">Reset demo</button>
</form></div></header>
@php($waiting=$case->awaitingFeedback()->count())
@if(($day && !$finished)||$waiting)
<div class="sim spread">
<div>
@if($day && !$finished)
<div><strong>Demo · Day {{ $day }} of 14</strong><div class="muted">{{ $today?'Today’s entry is saved.':'Advancing skips any unsaved check-in.' }} {{ $case->reminder?'Simulated days include the reminder at '.$case->reminder.' MYT.':'Reminders are off.' }}</div></div>
@endif
@if($waiting)<strong>{{ $waiting }} {{ $waiting===1?'clinic reply':'clinic replies' }} due next demo day</strong>@endif
</div>
<form method="post" action="{{ route('navigator.advance') }}" @if($day&&!$finished&&(!$today||$page==='check-in')) onsubmit="return confirm('Advance the demo? Unsaved changes will be lost. A day with no entry will be marked missed.')" @endif>
@csrf
<input type="hidden" name="day" value="{{ $day }}"><input type="hidden" name="scenario" value="{{ $case->scenario }}">
<button class="light">{{ $day===14&&!$waiting?'Finish demo':'Next day' }} →</button>
</form></div>
@endif
@if(session('message'))<p role="status" class="notice">{{ session('message') }}</p>@endif
@if(session('received'))
<div class="notice" role="alert"><strong>New clinic feedback</strong>
@foreach(session('received') as $id=>$name)
<div><a href="#feedback-{{ $id }}">{{ $name }} · Read sample reply →</a></div>
@endforeach
</div>
@endif
@if($errors->any())<p class="warning" role="alert">Please check your entries. {{ $errors->first() }}</p>@endif
@if($page==='overview')
<div class="spread"><h1>Your next steps</h1><a href="{{ $url('report') }}">View screening report →</a></div>
<section class="hero {{ $guide?'urgent':'' }}">
<div class="copy"><small>{{ $risk }} likelihood · M-CHAT-R {{ $score }}/20</small>
@if($guide)
<h2>{{ $risk==='High'?'Arrange an evaluation':($concern?'Talk through your concerns':'Arrange a follow-up') }}</h2>
<p>{{ $risk==='High'?'Contact a professional promptly about a developmental evaluation and early intervention.':($concern?'You noted a concern. Talk with a healthcare professional now, even with a low screening result.':'Ask a healthcare professional for the M-CHAT-R Follow-Up interview to clarify the screening result.') }}</p>
<a class="btn big" href="{{ $url('support') }}">Find professional help &nbsp; →</a>
@else
<h2>{{ $finished?'Your summary is ready':($today?'All done for today':'One day at a time') }}</h2>
<p>{{ $finished?'Look back at your notes and choose what to discuss at your next visit.':($today?'Thank you for taking a moment to notice how Adam plays and communicates. Come back tomorrow.':'Notice how Adam plays and communicates in everyday moments. Two short questions a day, at your own pace.') }}</p>
@if(!$day)
<form method="post" action="{{ route('navigator.start') }}">@csrf<button>Start 14-day journal →</button></form>
@else
<a class="btn" href="{{ $url($today||$finished?'journal':'check-in') }}">{{ $today||$finished?'View journal':'Start today’s check-in' }} &nbsp; →</a>
@endif
@endif</div></section>
@if($day)
<section><div class="spread"><h3>Observation progress</h3><a href="{{ $url('journal') }}">View journal →</a></div>
@if(!$guide&&!$finished)
@if($case->pending($today?$day+1:$day))
<p class="review">● &nbsp; Revisit an observation · {{ $today?'Tomorrow’s':'Today’s' }} check-in includes a question you were unsure about. It’s okay to take another look.</p>
@else
<p class="steady">● &nbsp; Observation ongoing · Keep adding everyday examples as you notice them.</p>
@endif
@endif
<div class="days">@for($i=1;$i<=14;$i++)<span @class(['done'=>$logs->has($i),'now'=>$day===$i,'miss'=>!$logs->has($i)&&$i<$day]) title="Day {{ $i }}">{{ $logs->has($i)?'✓':$i }}</span>@endfor</div>
<div class="spread muted"><strong>{{ $logs->count() }} of 14 days recorded</strong><span>{{ $finished?'Programme ended':'Day '.$day.' of 14' }} · {{ max(0,min($day-1,14)-$logs->where('day','<',$day)->count()) }} missed</span></div></section>
@endif
<div class="grid">
<a class="card" href="{{ $url('support') }}"><span class="glyph"><svg viewBox="0 0 24 24"><path d="{{ $icons['support'] }}"/></svg></span><h3>Find support <span>↗</span></h3><p>Explore clinics in Johor Bahru and save contacts for later.</p></a>
<a class="card" href="{{ $url('alerts') }}"><span class="glyph gold"><svg viewBox="0 0 24 24"><path d="{{ $icons['alerts'] }}"/></svg></span><h3>Daily reminders <span>↗</span></h3><p>{{ $case->reminder?'Check-in reminder at '.$case->reminder.' MYT.':'Your reminders are off.' }} Adjust your preferences.</p></a>
</div>
<p class="muted">Screening can miss signs. Your journal helps you remember examples, but cannot rule out autism or change Adam’s screening score. If you have concerns or notice lost skills, <a href="{{ $url('support') }}">discuss them with a professional</a> without waiting.</p>
@elseif($page==='check-in'||$page==='journal')
@include('navigator.journal')
@elseif($page==='support')
@include('navigator.support')
@elseif(in_array($page,['history','feedback']))
@include('navigator.'.$page)
@elseif($page==='alerts')
<h1>Notifications</h1><section>
<form method="post" action="{{ route('navigator.alerts') }}">@csrf<div class="spread"><h3>{{ $unread }} unread</h3><button class="light" name="action" value="read">Mark all read</button></div></form>
@forelse($alerts as $id=>$alert)<p class="line">{{ in_array($id,$case->seen??[])?'':'● ' }}{{ $alert }} <a href="{{ str_starts_with($id,'feedback-')?$url('feedback').'#'.$id:$url($id==='support'?'support':($id==='summary'?'journal':$check)) }}">Open →</a></p>@empty<p>No pending reminders.</p>@endforelse</section>
<section><h3>Reminder settings</h3><p>Reminders appear in this app when you open or refresh it. Times are in Malaysia time.</p>
<form class="row" method="post" action="{{ route('navigator.alerts') }}">@csrf<label><input type="checkbox" name="enabled" value="1" @checked($case->reminder)> Daily reminders</label><input aria-label="Reminder time" type="time" required name="time" value="{{ $case->reminder??'20:00' }}"><button>Save settings</button></form></section>
@else
<h1>{{ $names[$page] }}</h1><section><small>Example · {{ $label }}</small><h2>{{ $risk }} likelihood</h2><p>M-CHAT-R · {{ $score }} of 20 · Screening is not a diagnosis.</p>
<div class="row"><a class="btn" href="{{ $url('overview') }}">Smart Navigator →</a><a href="{{ $url($page==='dashboard'?'report':'dashboard') }}">{{ $page==='dashboard'?'Screening report':'Dashboard' }}</a></div></section>
@endif
<footer>Local prototype · Fictional family · Use sample information only</footer>
</main></body></html>

