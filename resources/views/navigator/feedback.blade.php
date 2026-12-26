<div class="spread"><h1>Professional feedback</h1><a href="{{ $url('history') }}">Sharing history →</a></div>
<p>{{ $child->child_name }}</p>
<p class="steady">Simulated replies only. No clinician reviewed your files and no appointment has been booked.</p>
@foreach($shares->whereNotNull('reply') as $share)
<section class="mail" id="feedback-{{ $share['id'] }}"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#feedback"/></svg>
    <small>Sample clinic reply · {{ $share['reply']['at'] }} MYT</small>
    <h3>{{ config('navigator.places.'.$share['clinic'].'.0') }}</h3>
    <p class="muted">Shared {{ $share['at'] }} MYT · {{ implode(' · ',array_merge($share['items'],isset($share['sample'])||($share['had_file']??false)?['Attachment']:[])) }}</p>
    <strong>Observations about your child</strong>
    <p>{{ $share['reply']['assessment'] }}</p>
    <strong>Appointment · {{ $share['reply']['appointment'] }}</strong>
    <p><strong>Next steps</strong><br>{{ $share['reply']['next'] }}</p>
    <a href="{{ route('navigator.page',['screen'=>$case->screening_id,'page'=>'support','q'=>config('navigator.places.'.$share['clinic'].'.0')]) }}">View clinic details →</a>
</section>
@endforeach
@if($shares->whereNotNull('reply')->isEmpty())
<p>No replies yet. Simulated feedback appears the day after sharing.</p>
@endif
