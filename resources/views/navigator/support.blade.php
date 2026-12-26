<small>Johor Bahru · Malaysia</small><h1>Find professional support</h1>
<p>Contact a clinic to confirm services, availability and referral requirements. Primary care clinics can be a starting point for questions about development.</p>
<form class="row" method="get"><input type="hidden" name="screen" value="{{ $case->screening_id }}"><input name="q" type="search" aria-label="Search by area or clinic" placeholder="Clinic or area" value="{{ request()->string('q') }}">
<select name="type" aria-label="Service">@foreach(['All services','Developmental assessment','Primary care'] as $type)<option @selected(request('type')===$type)>{{ $type }}</option>@endforeach</select>
<label><input name="saved" type="checkbox" value="1" @checked(request('saved'))> Saved ({{ count($case->saved??[]) }})</label><button>Search</button><a href="{{ $url('support') }}">Clear</a></form>
@php
$matches=0;
@endphp
@foreach(config('navigator.places') as $id=>$place)
@php
[$name,$type,$area,$address,$phone]=$place;
$saved=$case->saved[$id]??null;

@endphp
@continue((request('saved')&&!$saved)||!str_contains(strtolower($name.' '.$address),strtolower(trim(request()->string('q'))))||!in_array(request('type'),[null,'All services',$type]))
@php($matches++)
<section class="place"><svg class="art" aria-hidden="true"><use href="{{ asset('navigator-assets/icons.svg') }}#clinic"/></svg><small>{{ $type }} · {{ $area }}</small><h3>{{ $name }}</h3><p>{{ $address }}</p>
<div class="row"><a class="btn" target="_blank" rel="noreferrer" href="https://www.google.com/maps/dir/?api=1&destination={{ rawurlencode($address.', Malaysia') }}">Directions ↗</a>
@if($phone)<a href="tel:{{ $phone }}">Call {{ $phone }}</a>@endif
<a target="_blank" rel="noreferrer" href="{{ $place[5]??config('navigator.directory') }}">{{ $phone?'Official listing':'Contact & WhatsApp' }} ↗</a>
@if(!$saved)<form method="post" action="{{ route('navigator.support',$id) }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}"><button class="light" name="action" value="save">＋ Save clinic</button></form>@endif</div>
@if($saved)
<details><summary>Saved · {{ $saved['status'] }} · Edit notes</summary>
<form method="post" action="{{ route('navigator.support',$id) }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}">
<select name="status" aria-label="Consultation status">@foreach(['Interested','Contacted','Appointment arranged','Consultation completed'] as $status)<option @selected($saved['status']===$status)>{{ $status }}</option>@endforeach</select>
<textarea name="note" maxlength="500" aria-label="Consultation notes" placeholder="Private demo notes">{{ $saved['note'] }}</textarea><button name="action" value="save">Update</button> <button class="danger" name="action" value="remove">Remove from saved</button></form></details>
@endif
<details @if(old('recipient')===$id) open @endif><summary>Prepare sharing</summary>
<form method="post" enctype="multipart/form-data" action="{{ route('navigator.support',$id) }}">@csrf <input type="hidden" name="_child" value="{{ session('child_id') }}"><input type="hidden" name="screen" value="{{ $case->screening_id }}">
<input type="hidden" name="recipient" value="{{ $id }}">
<p>Choose a report, an attachment or both. This is a local simulation. No files leave this prototype.</p>
<label><input type="checkbox" name="items[]" value="Screening report"> Screening report</label>
@if($logs->count())<label><input type="checkbox" name="items[]" value="Observation summary"> Observation summary</label>@endif
<p><label>Optional fictional sample only (JPG, PNG or MP4, up to 2 MB)<br><input name="sample" type="file" accept="image/jpeg,image/png,video/mp4"></label></p>
<p><label><input type="checkbox" name="consent" required> I consent to sharing the selected items and attachment with {{ $name }} in this demo.</label></p><button name="action" value="share">Send</button>
</form></details></section>
@endforeach
@if(!$matches)<section>No matching clinics. <a href="{{ $url('support') }}">Show all clinics</a></section>@endif
