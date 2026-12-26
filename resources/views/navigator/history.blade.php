@if($receipt=session('receipt'))
<dialog id="sent" aria-labelledby="sent-title" open>
    <small>Local simulation · {{ $receipt['at'] }} MYT</small>
    <h2 id="sent-title">Sent successfully</h2>
    <p>To <strong>{{ config('navigator.places.'.$receipt['clinic'].'.0') }}</strong></p>
    <ul>
        @foreach($receipt['items'] as $item)<li>{{ $item }}</li>@endforeach
        @isset($receipt['filename'])<li>Attachment · {{ $receipt['filename'] }}</li>@endisset
    </ul>
    <p class="muted">Return tomorrow to receive a sample reply. No information left the prototype.</p>
    <form method="dialog"><button autofocus>View sharing history</button></form>
</dialog>
<script>const receiptDialog=document.getElementById('sent');receiptDialog.close();receiptDialog.showModal();</script>
@endif
<div class="spread"><h1>Sharing history</h1><a href="{{ $url('support') }}">Share with a clinic →</a></div>
<p>{{ $child->child_name }} · Simulated submissions for this screening. All times are Malaysia time.</p>
@forelse($shares as $key=>$share)
@php
    $place=$share['clinic'];
    $revoked=isset($share['revoked']);
@endphp
<section class="mail"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#letter"/></svg>
    <div class="spread">
        <small>{{ isset($share['sent'])?'Sent':'Consent recorded' }} {{ $share['at'] }} MYT</small>
        <span class="tag {{ $revoked?'archived':'' }}">{{ $revoked?'Revoked':(isset($share['sent'])?'Sent':'Consent only') }}</span>
    </div>
    <h3 class="line">{{ config("navigator.places.$place.0") }}</h3>
    @foreach($share['items'] as $item)
        <p><strong>{{ $item }}</strong>
        @if($item==='Screening report' && isset($share['report'])) · M-CHAT-R {{ $share['report']['score'] }}/20 · {{ $share['report']['likelihood'] }} likelihood @endif
        @if($item==='Observation summary' && isset($share['days'])) · {{ $share['days'] }}/14 days recorded @endif</p>
    @endforeach
    @isset($share['journal'])
    <details><summary>View shared observations</summary>
    @foreach($share['journal'] as $category=>$counts)
    <p>{{ $category }} · {{ $counts['Yes'] }} yes · {{ $counts['No'] }} no · {{ $counts['No opportunity'] }} no opportunity</p>
    @endforeach
    </details>
    @endisset
    @if(isset($share['sample'])||($share['had_file']??false))
    <p>Attachment · {{ $share['filename']??'Sample file' }}</p>
    @isset($share['sample'])
    <details><summary>View attachment</summary>
    @isset($share['id'])
    @php($preview=route('navigator.sample',['screen'=>$case->screening_id,'place'=>$key,'preview'=>$share['id']]))
    @if(str_ends_with($share['sample'],'.mp4'))<video class="preview" controls preload="none" src="{{ $preview }}"></video>
    @else<img loading="lazy" class="preview" src="{{ $preview }}" alt="Shared picture">@endif
    @endisset
    <a href="{{ route('navigator.sample',['place'=>$key,'screen'=>$case->screening_id]) }}">Download attachment</a></details>
    @endisset
    @endif
    @if(isset($share['reply']))<a href="{{ $url('feedback') }}#feedback-{{ $share['id'] }}">Read clinic feedback →</a>
    @elseif(!$revoked && isset($share['sent']))<p class="muted">Simulated reply expected tomorrow</p>@endif
    @if($revoked)<p>Access ended {{ $share['revoked'] }} MYT</p>
    @else
    <form class="line" method="post" action="{{ route('navigator.support',$place) }}" onsubmit="return confirm('Revoke consent and remove the attachment?')">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}">
        <input type="hidden" name="receipt" value="{{ $key }}">
        <button class="danger" name="action" value="revoke">Revoke consent</button>
    </form>
    @endif
</section>
@empty
<section><h3>No submissions yet</h3><p>Choose a clinic and open Prepare sharing to send your first sample.</p><a class="btn" href="{{ $url('support') }}">Find support →</a></section>
@endforelse
