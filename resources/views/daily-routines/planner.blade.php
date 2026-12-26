<form method="post" action="{{ route('daily-routines.build') }}" class="space-y-5">
@csrf
<input type="hidden" name="_child" value="{{ session('child_id') }}">
<div class="bg-forest-soft text-forest-dark p-5 rounded-2xl">
<h2 class="font-bold text-lg">Build your schedule</h2>
<p class="text-sm mt-1">Choose a few familiar activities first. Adjust the times to fit your family. Selected activities repeat daily alongside your existing routines.</p>
<p class="text-sm mt-2">Try showing your child a picture of each step. Allow time to switch activities and adapt the plan to their interests and comfort.</p>
</div>
@if($errors->any())<div role="alert" class="bg-red-50 text-red-800 p-4 rounded-xl">{{ $errors->first() }}</div>@endif
<label class="flex gap-3 items-start rounded-2xl border border-emerald-200 bg-emerald-50 p-4 cursor-pointer">
    <input class="mt-1 w-5 h-5 accent-emerald-800 shrink-0" type="checkbox" name="start_tomorrow" value="1" @checked(old('start_tomorrow'))>
    <span><strong>Start tomorrow · {{ today()->addDay()->format('j M') }}</strong>
    <span class="block text-sm text-slate-600 mt-1">Save now and start checklists and reminders tomorrow. Leave unchecked to start today.</span></span>
</label>
@foreach(App\Services\RoutinePlan::ACTIVITIES as $phase=>$options)
<fieldset class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
<h3 class="px-6 py-4 font-bold text-forest-dark {{ ['bg-amber-50','bg-emerald-50','bg-indigo-50'][$loop->index] }}">{{ ['☀','◒','☾'][$loop->index] }} &nbsp; {{ $phase }}</h3>
@foreach($options as $id=>[$name,$time,$minutes,$tip])
<div class="activity flex items-center justify-between gap-3 flex-wrap px-6 py-4 border-t border-slate-100">
<label class="cursor-pointer font-semibold flex gap-3 items-center"><input type="checkbox" name="activities[]" value="{{ $id }}" class="w-5 h-5 accent-emerald-800" @checked(in_array($id,(array)old('activities',[])))>{{ $name }}</label>
<div class="timing flex gap-3 text-sm"><label>Start <input type="time" name="times[{{ $id }}]" value="{{ old('times.'.$id,$time) }}" class="border rounded-lg p-2"></label>
<label>Minutes <input type="number" name="minutes[{{ $id }}]" value="{{ old('minutes.'.$id,$minutes) }}" class="border rounded-lg p-2 w-20"></label></div>
</div>
@endforeach
</fieldset>
@endforeach
<div class="flex gap-4 justify-between items-center">
<a class="text-forest font-semibold" href="{{ route('daily-routines.create') }}" target="_blank" rel="noopener">+ Custom activity ↗</a>
<button class="bg-forest text-white font-semibold px-6 py-3 rounded-xl">Generate schedule →</button>
</div>
<p class="text-sm text-slate-600">Custom activities open in a new tab. Save there, then return here to finish your selections.</p>
</form>
<style>.activity:not(:has(input:checked)) .timing{display:none}.activity:has(input:checked){background:#f3fbf6}</style>
<script>
document.querySelectorAll('.activity').forEach(row=>{
    const box=row.querySelector('input[type=checkbox]');
    function sync(){row.querySelectorAll('.timing input').forEach(field=>{field.disabled=!box.checked;field.required=box.checked})}
    box.addEventListener('change',sync);
    sync();
});
</script>
