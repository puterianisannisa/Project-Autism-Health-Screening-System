@php
$nav=['overview'=>'Overview','check-in'=>'Daily check-in','journal'=>'My journal','support'=>'Find support','history'=>'Sharing history','feedback'=>'Feedback','alerts'=>'Journal reminders'];
$url=fn($p)=>$p==='dashboard' && auth()->check() ? route('home') : ($p==='report'?route('reporting.show',\Illuminate\Support\Facades\DB::table('family_reports')->where('screening_id',$case->screening_id)->value('id')):route('navigator.page',['page'=>$p,'screen'=>$case->screening_id]));
$guide=$concern||$risk!=='Low';
$today=$logs->has($day);
$check=$finished?'journal':($day?'check-in':'overview');
$names=['dashboard'=>'Dashboard','report'=>'Screening report']+$nav;
@endphp
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $names[$page] }} · Smart Navigator</title><link rel="stylesheet" href="{{ asset('navigator-assets/style.css') }}"><link rel="stylesheet" href="{{ asset('navigator-assets/garden.css') }}"><style>.hero.guidance .result-low:before{background:#159264}</style>    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="navigator" class="page-{{ $page }}">
<aside>
<a class="brand" href="{{ $url('overview') }}"><svg viewBox="0 0 40 40" width="36"><circle cx="20" cy="20" r="19" fill="#ffcb51"/><path d="M29 10L23 24 10 30 16 16Z" fill="#115448"/><path d="M29 10L23 24 16 16Z" fill="white"/></svg>Smart Navigator</a>
<small>AESSS · Parent space</small>
<nav>@foreach($nav as $key=>$title)
<a @if($page===$key) aria-current="page" @endif @class(['active'=>$page===$key]) href="{{ $url($key==='check-in'?$check:$key) }}"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#{{ $key }}"/></svg>{{ $title }} @if($key==='alerts'&&$unread)<b class="count">{{ $unread }}</b>@endif</a>
@endforeach</nav>
<a class="back" href="{{ $url('dashboard') }}">← &nbsp; Back to dashboard</a>
</aside>
<main>
<x-demo-step />
@if($day && !$finished)<p>Day {{ $day }} of 14 · {{ $today?'Entry saved':'Check-in available' }}</p>@endif
@if(session('message'))<p role="status" class="notice">{{ session('message') }}</p>@endif
@if(session('received'))
<div class="notice" role="alert"><strong>New clinic feedback</strong>
@foreach(session('received') as $id=>$name)
<div><a href="#feedback-{{ $id }}">{{ $name }} · Read sample reply →</a></div>
@endforeach
</div>
@endif
@if($errors->any())<p class="warning" role="alert">Please check your entries. {{ $errors->first() }}</p>@endif
@if(isset($nav[$page]) && $page!=='overview')
<div class="landscape" aria-hidden="true"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#{{ ['history'=>'letter','support'=>'clinic'][$page]??$page }}"/></svg></div>
@endif
@if($page==='overview')
<div class="spread"><h1>Your next steps</h1><a href="{{ $url('report') }}">View screening report →</a></div>
<section class="hero {{ $risk==='High'?'high':($guide?'guidance':'journey') }}">
<div class="copy"><small class="result-{{ strtolower($risk) }}">{{ $risk }} likelihood · M-CHAT-R {{ $score }}/20</small>
@if($guide)
<h2>{{ $risk==='High'?'Arrange an evaluation':($concern?'Talk through your concerns':'Arrange a follow-up') }}</h2>
<p>{{ $risk==='High'?'Contact a professional promptly about a developmental evaluation and early intervention.':($concern?'You noted a concern. Talk with a healthcare professional now, even with a low screening result.':'Ask a healthcare professional for the M-CHAT-R Follow-Up interview to clarify the screening result.') }}</p>
<a class="btn big" href="{{ $url('support') }}">Find professional help &nbsp; →</a>
@else
<h2>{{ $finished?'Your summary is ready':($today?'All done for today':'One day at a time') }}</h2>
<p>{{ $finished?'Look back at your notes and choose what to discuss at your next visit.':($today?'Thank you for taking a moment to notice how your child plays and communicates. Come back tomorrow.':'Notice how your child plays and communicates in everyday moments. Two short questions a day, at your own pace.') }}</p>
@if(!$day)
<form method="post" action="{{ route('navigator.start') }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}"><button>Start 14-day journal →</button></form>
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
<a class="card" href="{{ $url('support') }}"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#clinic"/></svg><h3>Find support <span>↗</span></h3><p>Explore clinics in Johor Bahru and save contacts for later.</p></a>
<a class="card" href="{{ $url('alerts') }}"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#alerts"/></svg><h3>Daily reminders <span>↗</span></h3><p>{{ $case->reminder?'Check-in reminder at '.$case->reminder.' MYT.':'Your reminders are off.' }} Adjust your preferences.</p></a>
</div>
<p class="muted">Screening can miss signs. Your journal helps you remember examples, but cannot rule out autism or change your child’s screening score. If you have concerns or notice lost skills, <a href="{{ $url('support') }}">discuss them with a professional</a> without waiting.</p>
@elseif($page==='check-in'||$page==='journal')
@include('navigator.journal')
@elseif($page==='support')
@include('navigator.support')
@elseif(in_array($page,['history','feedback']))
@include('navigator.'.$page)
@elseif($page==='alerts')
<h1>Journal reminders</h1><div class="updates"><section>
<form method="post" action="{{ route('navigator.alerts') }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}"><div class="spread"><h3>{{ $unread }} unread</h3><button class="light" name="action" value="read">Mark all read</button></div></form>
@forelse($alerts as $id=>$alert)<p class="line"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#{{ str_starts_with($id,'feedback-')?'feedback':'alerts' }}"/></svg>{{ in_array($id,$case->seen??[])?'':'● ' }}{{ $alert }} <a href="{{ str_starts_with($id,'feedback-')?$url('feedback').'#'.$id:$url($id==='support'?'support':($id==='summary'?'journal':$check)) }}">Open →</a></p>@empty<p>No pending reminders.</p>@endforelse</section>
<section><h3>Reminder settings</h3><p>Reminders appear in this app when you open or refresh it. Times are in Malaysia time.</p>
<form class="row" method="post" action="{{ route('navigator.alerts') }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}"><label><input type="checkbox" name="enabled" value="1" @checked($case->reminder)> Daily reminders</label><input aria-label="Reminder time" type="time" required name="time" value="{{ $case->reminder??'20:00' }}"><button>Save settings</button></form></section></div>
@endif
<footer>AESSS · Clinic sharing is simulated · Use sample information only</footer>
</main></body></html>
