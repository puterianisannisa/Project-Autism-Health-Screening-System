<?php

namespace App\Http\Controllers;

use App\Models\NavigatorCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NavigatorController extends Controller
{
    private function current(): NavigatorCase
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $owner = session('navigator_owner') ?? request()->cookie('navigator_demo') ?? Str::uuid()->toString();
        if (! request()->cookie('navigator_demo')) {
            cookie()->queue('navigator_demo', $owner, 60 * 24 * 30);
        }
        session(['navigator_owner' => $owner]);
        $scenario = session('navigator_scenario', 'active');
        $initial = config("navigator.scenarios.$scenario")[3];
        $case = NavigatorCase::firstOrCreate(compact('owner', 'scenario'), [
            'started' => $initial ? today('Asia/Kuala_Lumpur')->subDays($initial - 1)->toDateString() : null,
        ]);
        if ($case->wasRecentlyCreated) {
            $case->refresh();
            for ($day = 1; $day < $initial; $day++) {
                if ($day === 4 && $scenario === 'active') {
                    continue;
                }
                $answers = [];
                foreach ($case->questions($day) as $id) {
                    $answers[$id] = ['value' => $id % 4 === 1 ? 'No' : 'Yes', 'confidence' => $day === 3 && $id === 4 ? 'Low' : 'High'];
                }
                $case->entries()->create(['day' => $day, 'answers' => $answers, 'note' => $day === 1 ? 'We played with blocks after breakfast.' : null, 'concern' => $scenario === 'concern' && $day === 5]);
                $case->unsetRelation('entries');
            }
        }

        return $case;
    }

    public function advance(Request $r): RedirectResponse
    {
        $case = $this->current();
        $day = $case->day();
        $journal = $day >= 1 && $day <= 14 && $case->entries->count() < 14;
        $pending = $case->awaitingFeedback();
        abort_unless(($journal || $pending->isNotEmpty())
            && $r->integer('day') === $day && $r->input('scenario') === $case->scenario, 409);
        $requests = $case->requests ?? [];
        $received = [];
        foreach ($pending as $key => $share) {
            $requests[$key]['reply'] = $case->simulatedReply($share);
            $received[$share['id']] = config('navigator.places.'.$share['clinic'].'.0');
        }
        if ($case->demo_offset < 255) {
            $case->demo_offset++;
        }
        if ($received) {
            $case->requests = $requests;
        }
        $case->save();
        if ($received) {
            return to_route('navigator.page', 'feedback')->with('received', $received);
        }

        return to_route('navigator.page', $day === 14 ? 'journal' : 'overview')
            ->with('message', $day === 14 ? 'Demo complete. Your summary is ready.' : 'Demo advanced to day '.($day + 1).'. Check Notifications for reminders.');
    }

    public function reset(Request $r): RedirectResponse
    {
        $case = $this->current();
        abort_unless($r->integer('case_id') === $case->id && $r->boolean('confirm'), 409);
        $files = collect($case->requests ?? [])->pluck('sample')->filter()->all();
        $case->delete();
        if ($files) {
            Storage::disk('local')->delete($files);
        }
        session()->forget(['receipt', 'received']);

        return to_route('navigator.page')->with('message', 'Demo reset to the starting state for this scenario.');
    }

    public function scenario(Request $r): RedirectResponse
    {
        $data = $r->validate(['scenario' => ['required', Rule::in(array_keys(config('navigator.scenarios')))]]);
        session(['navigator_scenario' => $data['scenario']]);

        return to_route('navigator.page');
    }

    public function show(Request $r, string $page = 'overview'): View|Response
    {
        abort_unless(in_array($page, ['overview', 'journal', 'check-in', 'support', 'alerts', 'report', 'dashboard', 'history', 'feedback']), 404);
        $case = $this->current();
        $day = $case->day();
        $logs = $case->entries->keyBy('day');
        $edit = $r->integer('day', $day);
        $entry = $logs->get($edit);
        if ($page === 'check-in') {
            abort_unless($edit >= 1 && $edit <= min(14, $day) && ($entry || $edit === $day), 404);
        }
        $ids = $page === 'check-in' ? ($entry ? array_keys($entry->answers) : $case->questions($edit)) : [];
        $alerts = $case->alerts();
        $unread = $alerts->except($case->seen ?? [])->count();
        [$label,$risk,$score] = config('navigator.scenarios.'.$case->scenario);
        $concern = $logs->contains('concern', true);
        $finished = $day > 14 || $logs->count() === 14;
        $answers = $logs->flatMap(fn ($log) => array_values($log->answers));

        $summary = $page === 'journal' ? $case->journalSummary() : [];
        $shares = collect($case->requests ?? [])->map(fn ($item, $key) => $item + ['clinic' => $key])->reverse()->sortByDesc('sent');
        $data = compact('case', 'day', 'page', 'logs', 'entry', 'ids', 'edit', 'alerts', 'unread', 'label', 'risk', 'score', 'concern', 'finished', 'answers', 'summary', 'shares');
        if ($page === 'journal' && $day && $r->boolean('download')) {
            return response()->view('navigator.download', $data, 200, [
                'Content-Disposition' => 'attachment; filename="observation-summary.html"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return view('navigator.index', $data);
    }

    public function start(): RedirectResponse
    {
        $case = $this->current();
        abort_if($case->started || in_array($case->scenario, ['moderate', 'high']), 409);
        $case->started = today('Asia/Kuala_Lumpur')->toDateString();
        $case->save();

        return to_route('navigator.page', 'check-in');
    }

    public function record(Request $r, int $day): RedirectResponse
    {
        $case = $this->current();
        $entry = $case->entries->firstWhere('day', $day);
        abort_unless($day >= 1 && $day <= min(14, $case->day()) && ($entry || $case->day() === $day), 404);
        $ids = $entry ? array_keys($entry->answers) : $case->questions($day);
        $rules = ['note' => 'nullable|string|max:1000', 'concern' => 'nullable|boolean'];
        foreach ($ids as $id) {
            $rules["answers.$id.value"] = 'required|in:Yes,No,No opportunity';
            $rules["answers.$id.confidence"] = "required_unless:answers.$id.value,No opportunity|nullable|in:Low,Medium,High";
        }
        $data = $r->validate($rules);
        $answers = [];
        foreach ($ids as $id) {
            $answer = $data['answers'][$id];
            $answers[$id] = ['value' => $answer['value'], 'confidence' => $answer['value'] === 'No opportunity' ? null : $answer['confidence']];
        }
        $case->entries()->updateOrCreate(['day' => $day], ['answers' => $answers, 'note' => $data['note'] ?? null, 'concern' => $r->boolean('concern')]);

        return to_route('navigator.page', $entry && ! $r->boolean('concern') ? 'journal' : 'overview')->with('message', 'Day '.$day.' saved. Your journal is up to date.');
    }

    public function remove(int $day): RedirectResponse
    {
        $this->current()->entries()->where('day', $day)->firstOrFail()->delete();

        return to_route('navigator.page', 'journal')->with('message', 'Entry removed.');
    }

    public function support(Request $r, string $place): RedirectResponse
    {
        abort_unless(array_key_exists($place, config('navigator.places')), 404);
        $case = $this->current();
        $saved = $case->saved ?? [];
        $requests = $case->requests ?? [];
        $data = $r->validate(['action' => 'required|in:save,remove,share,revoke', 'status' => 'sometimes|required|in:Interested,Contacted,Appointment arranged,Consultation completed', 'note' => 'nullable|string|max:500']);
        $action = $data['action'];
        if ($action === 'remove') {
            unset($saved[$place]);
        }
        if ($action === 'save') {
            $saved[$place] = ['status' => $data['status'] ?? 'Interested', 'note' => $data['note'] ?? ''];
        }
        if ($action === 'share') {
            $r->validate([
                'sample' => 'nullable|file|mimes:jpg,jpeg,png,mp4|max:2048|required_without:items',
                'consent' => 'accepted',
                'items' => 'required_without:sample|array|min:1',
                'items.*' => ['distinct', Rule::in($case->entries->isEmpty() ? ['Screening report'] : ['Screening report', 'Observation summary'])],
            ]);
            $share = ['items' => $r->input('items', [])];
            if ($r->hasFile('sample')) {
                $file = $r->file('sample');
                $share['sample'] = $file->store('navigator-samples', 'local');
                abort_unless($share['sample'], 500);
                $share['filename'] = $file->getClientOriginalName();
            }
            if (isset($requests[$place])) {
                $old = $requests[$place];
                $old['clinic'] = $place;
                $requests[$old['id'] ?? (string) Str::uuid()] = $old;
                unset($requests[$place]);
            }
            $share['id'] = (string) Str::uuid();
            $share['clinic'] = $place;
            $sent = now('Asia/Kuala_Lumpur')->addDays($case->demo_offset);
            $share['sent'] = $sent->timestamp;
            $share['at'] = $sent->format('d M Y H:i');
            if (in_array('Screening report', $share['items'])) {
                [,$likelihood,$score] = config('navigator.scenarios.'.$case->scenario);
                $share['report'] = compact('likelihood', 'score');
            }
            if (in_array('Observation summary', $share['items'])) {
                abort_unless($case->entries->isNotEmpty(), 422);
                $share['journal'] = $case->journalSummary()['rows'];
                $share['days'] = $case->entries->count();
            }
            $requests[$place] = $share;
        }
        if ($action === 'revoke') {
            $key = $r->input('receipt', $place);
            abort_unless(is_string($key) && isset($requests[$key]) && ($requests[$key]['clinic'] ?? $key) === $place && ! isset($requests[$key]['revoked']), 404);
            $previous = $requests[$key];
            $previous['clinic'] = $place;
            $previous['revoked'] = now('Asia/Kuala_Lumpur')->addDays($case->demo_offset)->format('d M Y H:i');
            $previous['had_file'] = isset($previous['sample']);
            if (isset($previous['sample'])) {
                Storage::disk('local')->delete($previous['sample']);
            }
            unset($previous['sample'],$previous['report'],$previous['journal'],$requests[$key]);
            $requests[$previous['id'] ?? (string) Str::uuid()] = $previous;
        }
        $case->saved = $saved;
        $case->requests = $requests;
        $case->save();
        if ($action === 'share') {
            return to_route('navigator.page', 'history')->with('receipt', $share);
        }
        if ($action === 'revoke') {
            return to_route('navigator.page', 'history')->with('message', 'Consent revoked. The receipt remains in your history.');
        }

        return to_route('navigator.page', 'support')->with('message', match ($action) {
            'save' => 'Saved to your list.','remove' => 'Removed from your list.', 'revoke' => 'Consent revoked.'
        });
    }

    public function sample(Request $r, string $place): StreamedResponse
    {
        $share = $this->current()->requests[$place] ?? [];
        $file = $share['sample'] ?? null;
        abort_unless($file, 404);
        if ($r->has('preview')) {
            abort_unless(isset($share['id']) && $share['id'] === $r->query('preview'), 404);

            return Storage::disk('local')->response($file, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        }

        return Storage::disk('local')->download($file);
    }

    public function preferences(Request $r): RedirectResponse
    {
        $case = $this->current();
        if ($r->input('action') === 'read') {
            $case->seen = array_values(array_unique([...($case->seen ?? []), ...$case->alerts()->keys()->all()]));
        } else {
            $r->validate(['time' => 'required|date_format:H:i']);
            $case->reminder = $r->boolean('enabled') ? $r->input('time') : null;
        }
        $case->save();

        return to_route('navigator.page', 'alerts')->with('message', 'Updated.');
    }
}
