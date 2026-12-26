<?php

namespace App\Http\Controllers;

use App\Models\NavigatorCase;
use App\Models\ScreeningSession;
use App\Services\FamilyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FamilyReportController extends Controller
{
    public function generate(Request $request): RedirectResponse
    {
        $screen = FamilyData::latest($request->attributes->get('familyChild'));
        if (! $screen) {
            return to_route('screening.create');
        }

        return to_route('reporting.show', FamilyData::generate($screen));
    }

    public function show(Request $request, ?int $report = null): View
    {
        $child = $request->attributes->get('familyChild');
        $history = DB::table('family_reports as f')->join('screening_sessions as s', 's.screening_id', '=', 'f.screening_id')->where('f.child_id', $child->id)->where('s.child_id', $child->id)->orderByDesc('f.id')->select('f.*', 's.total_score', 's.risk_level', 's.screening_date', 's.archived_at')->get();
        $current = $report ? $history->firstWhere('id', $report) : $history->first(fn ($r) => ! $r->archived_at);
        abort_if($report !== null && ! $current, 404);
        $summary = FamilyData::summary($child);
        $cases = NavigatorCase::where('child_id', $child->id)->with('entries')->get()->keyBy('screening_id');
        $journal = $current ? $cases->get($current->screening_id) : null;
        $files = $current ? DB::table('report_files')->where('family_report_id', $current->id)->get() : collect();
        $logs = DB::table('routine_logs')->where('child_id', $child->id)->orderByDesc('routine_date')->get();
        $screen = $current ? ScreeningSession::with('responses.question')->findOrFail($current->screening_id) : null;

        return view('family-report', compact('child', 'history', 'current', 'journal', 'files', 'logs', 'screen', 'cases') + $summary);
    }

    public function update(Request $request, int $report): RedirectResponse
    {
        $query = DB::table('family_reports')->where('child_id', session('child_id'))->where('id', $report);
        $record = $query->firstOrFail();
        $data = $request->validate(['notes' => 'nullable|string|max:3000', 'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120']);
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('family-reports', 'local');
            abort_unless($path, 500);
            DB::table('report_files')->insert(['family_report_id' => $report, 'path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        }
        $query->update(['notes' => $request->has('notes') ? ($data['notes'] ?? null) : $record->notes, 'updated_at' => now()]);

        return to_route('reporting.show', $report)->with('status', 'Report updated.');
    }

    public function download(int $file): StreamedResponse
    {
        $row = DB::table('report_files')->join('family_reports', 'family_reports.id', '=', 'report_files.family_report_id')->where('child_id', session('child_id'))->where('report_files.id', $file)->firstOrFail();

        return Storage::disk('local')->download($row->path);
    }

    public function notifications(Request $request): View
    {
        $child = $request->attributes->get('familyChild');

        return view('family-report', compact('child') + FamilyData::summary($child));
    }

    public function read(Request $request): RedirectResponse
    {
        $child = $request->attributes->get('familyChild');
        foreach (FamilyData::summary($child)['unread']->keys() as $key) {
            DB::table('family_reads')->insertOrIgnore(['child_id' => $child->id, 'event' => $key]);
        }

        return to_route('notifications');
    }
}
