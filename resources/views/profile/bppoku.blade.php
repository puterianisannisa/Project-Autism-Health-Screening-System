@extends('layouts.app')
@section('title', 'BPPOKU')
@section('content')
<p><a href="{{ route('profile') }}">← Back to profile</a></p>
<h1>BPPOKU (Pindaan 2019) Bahagian A</h1>
<p><strong>{{ $child->child_name }}</strong> · MyKid {{ $child->my_kid_no ?? 'not filled in yet' }}</p>
<form method="post" action="{{ route('bppoku.save', $child->id) }}">
    @csrf @method('PUT')
    @foreach ($sections as $title => $fields)
    <section class="card">
        <h2>{{ $title }}</h2>
        @foreach ($fields as $key => $field)
            @php $must = in_array($key, \App\Support\BppokuForm::ALWAYS); $value = old("form.$key", $values[$key] ?? ''); @endphp
            <label>{{ is_array($field) ? $field[0] : $field }}
            @if (is_array($field))
                <select name="form[{{ $key }}]" @required($must)>
                    <option value="">- pilih -</option>
                    @foreach ($field[1] as $o) <option @selected($value === $o)>{{ $o }}</option> @endforeach
                </select>
            @else
                <input name="form[{{ $key }}]" value="{{ $value }}" @required($must)>
            @endif
            </label>
        @endforeach
    </section>
    @endforeach
    <section class="card">
        <p>* wajib diisi. Waris: isi No. MyKad atau No. pasport. Maklumat pendidikan, pekerjaan dan No. pendaftaran lama hanya wajib jika berkenaan.</p>
        <p>Status: <strong>{{ $doc?->jkm_reg_status ?? 'Not saved yet' }}</strong>
            @if ($doc?->submission_date) (submitted on {{ $doc->submission_date }}) @endif</p>
        @if (($doc?->jkm_reg_status ?? 'Draft') === 'Draft')
            <button name="action" value="draft" formnovalidate>Save draft</button>
            <button name="action" value="submit" onclick="return confirm('Submit this form?')">Submit</button>
        @else
            <button name="action" value="draft">Update form</button>
        @endif
        <button type="button" class="danger"
            onclick="if (confirm('Clear all fields?')) this.form.querySelectorAll('input:not([type=hidden]), select').forEach(e => e.value = '')">Clear all</button>
    </section>
</form>
@if ($doc?->jkm_reg_status === 'Draft')
<form method="post" action="{{ route('bppoku.destroy', $child->id) }}" onsubmit="return confirm('Delete this draft?')">
    @csrf @method('DELETE')
    <button class="danger">Delete draft</button>
</form>
@endif
@endsection
