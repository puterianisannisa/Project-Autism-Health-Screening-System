<div class="spread"><h1>Professional feedback</h1><a href="{{ $url('history') }}">Sharing history →</a></div>
<p>Adam Tan · 24 months · Johor Bahru</p>
<p class="steady">Simulated replies only. No clinician reviewed your files and no appointment has been booked.</p>
@foreach($shares->whereNotNull('reply') as $share)
<section class="mail" id="feedback-{{ $share['id'] }}"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#feedback"/></svg>
    <small>Sample clinic reply · {{ $share['reply']['at'] }} MYT</small>
    <h3>{{ config('navigator.places.'.$share['clinic'].'.0') }}</h3>
    <p class="muted">Shared {{ $share['at'] }} MYT · {{ implode(' · ',array_merge($share['items'],isset($share['sample'])||($share['had_file']??false)?['Attachment']:[])) }}</p>
    <strong>Observations about Adam</strong>
    <p>{{ $share['reply']['assessment'] }}</p>
    <strong>Appointment · {{ $share['reply']['appointment'] }}</strong>
    <p><strong>Next steps</strong><br>{{ $share['reply']['next'] }}</p>
    <a href="{{ route('navigator.page',['page'=>'support','q'=>config('navigator.places.'.$share['clinic'].'.0')]) }}">View clinic details →</a>
</section>
@endforeach
@if($shares->whereNotNull('reply')->isEmpty())
<h2>Example feedback</h2><p>These examples are separate from your submissions.</p>
@foreach(config('navigator.feedback') as $reply)
<section class="mail"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#feedback"/></svg>
    <div class="spread"><small>{{ $reply['at'] }} MYT</small>
        <span class="tag {{ $reply['visit']?'pending':'' }}">{{ $reply['visit']?'Appointment recommended':'No extra appointment suggested' }}</span>
    </div>
    <h3 class="line">{{ $reply['name'] }}</h3>
    <strong>{{ $reply['role'] }}</strong> · {{ $reply['clinic'] }}
    <p class="muted">Reviewed {{ $reply['items'] }} · Shared {{ $reply['shared'] }} MYT</p>
    <strong>What I noticed about Adam</strong>
    <p>{{ $reply['assessment'] }}</p>
    <div class="advice"><strong>Appointment guidance</strong><p>{{ $reply['reason'] }}</p></div>
    <strong>What you can do next</strong>
    <p>{{ $reply['next'] }}</p>
    <details><summary>View clinic details</summary>
        <p><strong>{{ $reply['clinic'] }}</strong> · Fictional clinic<br>{{ $reply['area'] }}, Johor Bahru · {{ $reply['hours'] }}<br>{{ $reply['contact'] }}</p>
        <a href="{{ $url('support') }}">Find local support →</a>
    </details>
</section>
@endforeach

@endif
