<?php

namespace App\Http\Controllers;

use App\Models\NavigatorCase;
use App\Models\ScreeningSession;
use App\Services\FamilyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NavigatorController extends Controller
{
    private function current(): NavigatorCase
    {
        $child = request()->attributes->get('familyChild');
        $id = request()->integer('screen') ?: FamilyData::latest($child)?->screening_id;
        $case = NavigatorCase::where('child_id', $child->id)->where('screening_id', $id)->firstOrFail();
        FamilyData::refresh($case);

        return $case;
    }

    public function show(Request $r, string $page = 'overview'): View|Response|RedirectResponse
    {
        abort_unless(in_array($page, ['overview', 'journal', 'check-in', 'support', 'alerts', 'report', 'dashboard', 'history', 'feedback']), 404);
        if (! $r->integer('screen') && ! FamilyData::latest($r->attributes->get('familyChild'))) {
            return to_route('screening.index')->with('success', 'Complete a screening to open your Navigator.');
        }
        if ($page === 'dashboard') {
            return to_route('home');
        }
        $case = $this->current();
        if ($page === 'report') {
            return to_route('reporting.show', DB::table('family_reports')->where('screening_id', $case->screening_id)->firstOrFail()->id);
        }
        $child = $r->attributes->get('familyChild');
        $screen = ScreeningSession::where('child_id', $child->id)->findOrFail($case->screening_id);
        $day = $case->day();
        $logs = $case->entries->keyBy('day');
        if ($page === 'check-in' && ! $r->has('day') && ($day < 1 || $day > 14)) {
            return to_route('navigator.page', ['page' => $day > 14 ? 'journal' : 'overview', 'screen' => $case->screening_id]);
        }

        $edit = $r->integer('day', $day);
        $entry = $logs->get($edit);
        if ($page === 'check-in') {
            abort_unless($edit >= 1 && $edit <= min(14, $day) && ($entry || $edit === $day), 404);
        }
        $ids = $page === 'check-in' ? ($entry ? array_keys($entry->answers) : $case->questions($edit)) : [];
        $alerts = $case->alerts();
        $read = DB::table('family_reads')->where('child_id', $child->id)->pluck('event');
        $case->seen = $alerts->keys()->filter(fn ($id) => $read->contains('case-'.$case->id.'-'.$id))->values()->all();
        $unread = $alerts->except($case->seen)->count();
        [$label,$risk,$score] = ['Screening', $screen->risk_level, $screen->total_score];
        $concern = $logs->contains('concern', true);
        $finished = $day > 14 || $logs->count() === 14;
        $answers = $logs->flatMap(fn ($log) => array_values($log->answers));

        $summary = $page === 'journal' ? $case->journalSummary() : [];
        $shares = collect($case->requests ?? [])->map(fn ($item, $key) => $item + ['clinic' => $key])->reverse()->sortByDesc('sent');
        $data = compact('child', 'case', 'day', 'page', 'logs', 'entry', 'ids', 'edit', 'alerts', 'unread', 'label', 'risk', 'score', 'concern', 'finished', 'answers', 'summary', 'shares');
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

        return to_route('navigator.page', ['page' => 'check-in', 'screen' => request()->integer('screen')]);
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

        return to_route('navigator.page', ['page' => $entry && ! $r->boolean('concern') ? 'journal' : 'overview', 'screen' => $case->screening_id])->with('message', 'Day '.$day.' saved. Your journal is up to date.');
    }

    public function remove(int $day): RedirectResponse
    {
        $this->current()->entries()->where('day', $day)->firstOrFail()->delete();

        return to_route('navigator.page', ['page' => 'journal', 'screen' => request()->integer('screen')])->with('message', 'Entry removed.');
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
                $screen = ScreeningSession::findOrFail($case->screening_id);
                $likelihood = $screen->risk_level;
                $score = $screen->total_score;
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
            return to_route('navigator.page', ['page' => 'history', 'screen' => request()->integer('screen')])->with('receipt', $share);
        }
        if ($action === 'revoke') {
            return to_route('navigator.page', ['page' => 'history', 'screen' => request()->integer('screen')])->with('message', 'Consent revoked. The receipt remains in your history.');
        }

        return to_route('navigator.page', ['page' => 'support', 'screen' => request()->integer('screen')])->with('message', match ($action) {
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
            foreach ($case->alerts()->keys() as $id) {
                DB::table('family_reads')->insertOrIgnore(['child_id' => $case->child_id, 'event' => 'case-'.$case->id.'-'.$id]);
            }
            $case->seen = array_values(array_unique([...($case->seen ?? []), ...$case->alerts()->keys()->all()]));
        } else {
            $r->validate(['time' => 'required|date_format:H:i']);
            $case->reminder = $r->boolean('enabled') ? $r->input('time') : null;
        }
        $case->save();

        return to_route('navigator.page', ['page' => 'alerts', 'screen' => request()->integer('screen')])->with('message', 'Updated.');
    }
}
