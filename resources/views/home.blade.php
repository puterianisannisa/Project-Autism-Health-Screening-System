<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Family dashboard · AESSS</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css?v=family') }}">
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="dashboard">
<header><div class="wrap">
    <strong class="brand"><svg aria-hidden="true"><use href="{{ asset('family-icons.svg?v=family') }}#sun"/></svg><span>AESSS<em>Autism Screening Support System</em></span></strong>
    <nav>
        @if($child)<a class="family-bell" href="{{ route('notifications') }}">Notifications ({{ $unread->count() }})</a>@endif
        <a href="{{ route('profile') }}#account">My profile</a>
        @if($user->role === 'parent')
            <a href="{{ route('profile') }}#children">Child profiles</a>
        @endif
        <form method="post" action="{{ route('logout') }}">@csrf<button>Log out</button></form>
    </nav>
</div></header>
<main class="wrap">
    <div class="intro">
        <h1>Welcome, {{ str($user->name)->before(' ') }}</h1>
        <x-child-picker />
        <time>{{ now('Asia/Kuala_Lumpur')->format('l, j F Y') }}</time>
    </div>
    @if($user->role === 'parent')
    <div class="overview">
        <section class="family">
            <small>Family dashboard</small>
            <h2>{{ $child?->child_name ?? 'Add your first child' }}</h2>
            @if($child)
                <p>{{ $child->ageLabel() }} old · BPPOKU {{ $child->document?->jkm_reg_status ?? 'not started' }}</p>
            @else
                <p>Save your child’s details to get started.</p>
            @endif
            <a class="primary" href="{{ route('profile') }}#children">{{ $child ? 'Manage child profile' : 'Add a child' }} →</a>
        </section>
        <section class="routine">
            <svg class="planner" aria-hidden="true"><use href="{{ asset('family-icons.svg?v=family') }}#planner"/></svg>
            <small>Today’s routines</small>
            <h2>{{ $total ? "$done of $total complete" : (($hasSchedule ?? false) ? 'Your schedule' : 'Plan your day') }}</h2>
            @if($total)
                <progress aria-label="Active routines completed" max="{{ $total }}" value="{{ $done }}"></progress>
            @else
                <p>Nothing scheduled today.</p>
            @endif
            @if($child)<div class="links"><a href="{{ route('daily-routines.index',['view'=>'checklist']) }}#my-routines-list">Checklist →</a>
            @if($hasSchedule)
                <a href="{{ route('daily-routines.index') }}">View schedule</a>
            @else
                <a href="{{ route('daily-routines.index',['view'=>'plan']) }}">Plan day</a>
            @endif
            <a href="{{ route('daily-routines.create') }}">+ Custom activity</a></div>@endif
        </section>
    </div>
    @if($child)<h2 class="tools">Screening and support</h2>
    @if($draft)<p><a href="{{ route('screening.edit',$draft) }}">Resume unfinished screening →</a></p>@endif
    @if($latest)
        <p>Latest screening · {{ $latest->screening_date->format('j M Y') }} · {{ $latest->total_score }}/20 · {{ $latest->risk_level }} likelihood</p>
        @if($case?->started)<p>Journal · {{ $case->entries->count() }}/14 days recorded · {{ $case->day()>14?'Period ended':'Day '.$case->day() }}</p>@endif
        @if($latest->risk_level!=='Low'||$case?->entries->contains('concern',true))<a class="primary" href="{{ route('navigator.page','support') }}">Find professional support →</a>@endif
    @else<p>Complete a screening to see your child’s report and follow-up options.</p>@endif
    <div class="panel">
        @foreach([
            ['check-in','Autism screening','Start a new screening or revisit a previous session.',route('screening.create'),$latest?'Rescreen':'Start screening',route('screening.index'),'Screening history'],
            ['journal','Reports & Analytics','Review results, update reports and explore trends.',route('reporting.index'),'View reports',route('reporting.history'),'Report history'],
        ] as [$icon,$title,$description,$url,$action,$more,$secondary])
            <section>
                <svg aria-hidden="true"><use href="{{ asset('family-icons.svg?v=family') }}#{{ $icon }}"/></svg>
                <div><h3>{{ $title }}</h3><p>{{ $description }}</p></div>
                <div class="links"><a href="{{ $more }}">{{ $secondary }}</a><a class="action" href="{{ $url }}">{{ $action }} →</a></div>
            </section>
        @endforeach
        @if($latest)
            <section>
                <svg aria-hidden="true"><use href="{{ asset('family-icons.svg?v=family') }}#support"/></svg>
                <div><h3><a href="{{ route('navigator.page') }}">Smart Next Step Navigator</a></h3><p>Record everyday observations or find a clinic nearby.</p></div>
                <div class="links"><a href="{{ route('navigator.page','support') }}">Find professional help</a><a class="action" href="{{ route('navigator.page','check-in') }}">{{ $case?->started ? ($case->day()>14?'View journal':'Daily check-in') : 'View next steps' }} →</a></div>
            </section>
        @endif
    </div>
    @endif
    @else
        <a href="{{ route('profile') }}">Manage administrator profile →</a>
    @endif
@if($child)
    <div class="panel">
    <section><h3>Today’s checklist</h3>@forelse($routines as $task)<p>{{ $task->is_completed?'✓':'○' }} {{ substr($task->scheduled_time,0,5) }} · {{ $task->title }}</p>@empty<p>No tasks scheduled.</p>@endforelse</section>
    <section><h3>Unread updates</h3>@forelse($unread->take(3) as [$text,$url])<a href="{{ $url }}">{{ $text }} →</a>@empty<p>You’re caught up.</p>@endforelse</section>
    </div>
    @endif
</main>
</body>
</html>
