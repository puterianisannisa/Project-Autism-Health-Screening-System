@php
    $pending=$case->pending(15);
    $follow=$concern||$risk!=='Low';
    $review=$pending||$summary['repeated'];
    $maxCount=max(1,...array_values(array_map('array_sum',$summary['rows'])));
    $opportunities=$answers->where('value','!=','No opportunity')->count();
@endphp
<section class="report">
    <small>{{ $finished?'Final summary':'Progress so far' }} · Started {{ \Illuminate\Support\Carbon::parse($case->started)->format('d M Y') }}</small>
    <h2>14-day observation summary</h2>
    <div class="totals">
        <div><strong>{{ $logs->count() }}/14</strong>Days completed</div>
        <div><strong>{{ $answers->count() }}</strong>Responses</div>
        <div><strong>{{ $answers->where('confidence','Low')->count() }}</strong>Low confidence</div>
    </div>
    <h3>Observation categories</h3>
    <p class="muted">Bar length shows the number of responses, including repeats. It does not measure ability.</p>
    <div class="row key"><span>Yes</span><span>No</span><span>No opportunity</span></div>
    @foreach($summary['rows'] as $category=>$counts)
    <div class="category">
        <strong>{{ $category }}</strong>
        <div class="track" aria-hidden="true">@foreach($counts as $count)<i style="width:{{ 100*$count/$maxCount }}%"></i>@endforeach</div>
        <div class="muted">{{ $counts['Yes'] }} yes · {{ $counts['No'] }} no · {{ $counts['No opportunity'] }} no opportunity</div>
    </div>
    @endforeach
    <h3>Weekly activity</h3>
    @foreach($summary['weeks'] as $week=>$stats)
    <div class="line">Week {{ $week }} · {{ $week===2 && $day<8?'Upcoming':$stats['days'].' days recorded · '.$stats['responses'].' responses · '.$stats['uncertain'].' low confidence' }}</div>
    @endforeach
</section>
<section class="report">
    <small>Original M-CHAT-R · {{ $risk }} likelihood · {{ $score }}/20</small>
    <h3>What your notes suggest</h3>
    <div @class(['signal','warning'=>$follow,'review'=>!$follow && $review,'steady'=>!$follow && !$review])>
        ● {{ $follow?'Discuss with a professional':($review?'Review your observations':($finished?'Journal complete':'Observation ongoing')) }}
    </div>
    @if(!$opportunities)
        <p>There aren’t enough everyday examples to describe a pattern. “No opportunity” means you didn’t get a chance to observe, so it is counted separately.</p>
    @else
        <p>You recorded {{ $answers->where('value','Yes')->count() }} “Yes” and {{ $answers->where('value','No')->count() }} “No” responses across {{ $opportunities }} opportunities. A “No” describes that moment. It doesn’t establish what Adam can do in other settings.</p>
        @if($summary['positive'])
            <p><strong>An example you observed</strong><br>{{ collect($summary['positive'])->last() }} You answered “Yes”. Write down what helped Adam take part so you can share that context.</p>
        @endif
        @foreach($summary['repeated'] as $id=>$days)
            <p><strong>Worth discussing</strong> · You answered “No” on days {{ implode(', ',$days) }} for “{{ config("navigator.questions.$id.1") }}” Bring these examples to a healthcare professional and describe what was happening each time.</p>
        @endforeach
    @endif
    @if($pending)
        <p>{{ count($pending) }} {{ count($pending)===1?'question remains':'questions remain' }} uncertain or lacked an opportunity. {{ $finished?'Keep these questions with your notes.':'Try again during a familiar routine, without asking Adam to perform.' }}</p>
    @elseif(!$finished && !$follow)
        <p>Choose a familiar time for the next check-in, such as playtime or a meal. Note how Adam communicates in his own way.</p>
    @endif
    @if($concern)<p><strong>You flagged a concern.</strong> Contact a professional now and bring this summary. You can continue the journal while you arrange a visit.</p>@endif
    <p class="muted">This journal cannot determine Adam’s current clinical condition or change his screening score. If you notice lost skills or have concerns, talk to his doctor without waiting for day 14.</p>
    @unless($offline??false)<a class="btn {{ $follow?'big':'' }}" href="{{ $url('support') }}">{{ $follow?'Find professional help':'Find professional support' }} →</a>@endunless
</section>
