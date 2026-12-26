@php($profiles = App\Models\Child::where('user_id',auth()->id())->orderBy('id')->get(['id','child_name']))
@if($profiles->count()>1)
<form class="family-picker" action="{{ route('children.select') }}" method="post">
    @csrf
    <input type="hidden" name="destination" value="{{ match(true) {
        request()->routeIs('daily-routines.*') => 'daily-routines.index',
        request()->routeIs('screening.*') => 'screening.index',
        request()->routeIs('reporting.*') => 'reporting.index',
        request()->routeIs('notifications') => 'notifications',
        request()->routeIs('navigator.*') => 'navigator.page',
        default => 'home',
    } }}">
    @if(request()->routeIs('daily-routines.index'))
        <input type="hidden" name="view" value="{{ $mode ?? request()->string('view') }}">
    @endif
    <label>Child
        <select name="child_id">
            @foreach($profiles as $option)
                <option value="{{ $option->id }}" @selected(session('child_id')==$option->id)>{{ $option->child_name }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit">Switch</button>
</form>
@endif
