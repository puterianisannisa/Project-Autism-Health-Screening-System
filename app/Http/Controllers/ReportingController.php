<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportNotification;
use App\Services\ReportingDataAdapter;
use Database\Seeders\ReportingSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportingController extends Controller
{
    public function __construct(
        private readonly ReportingDataAdapter $adapter
    ) {}

    public function index(Request $request): View
    {
        $children = $this->adapter->getChildren();
        $activeChild = $this->resolveActiveChild($request);
        $screenings = $this->adapter->getScreeningsForChild($activeChild['id']);
        $routines = $this->adapter->getRoutineLogsForChild($activeChild['id']);

        $reports = Report::query()
            ->where('child_id', $activeChild['id'])
            ->latest('report_date')
            ->latest('id')
            ->get();

        $latestReport = $reports->first();
        $latestScreening = $screenings[0] ?? null;

        $activeRiskLevel = $latestReport?->risk_level
            ?? ($latestScreening['risk_level'] ?? 'Low');
        $activeRiskScore = $latestReport?->risk_score
            ?? ($latestScreening['score'] ?? null);
        $activeNextStep = $latestReport?->next_step_action
            ?? Report::nextStepActionForRisk($activeRiskLevel);

        $doneRoutines = collect($routines)->where('status', 'Done')->count();
        $routineRate = count($routines) > 0
            ? (int) round(($doneRoutines / count($routines)) * 100)
            : 0;

        $unreadCount = ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->where('is_read', false)
            ->count();

        $recentNotifications = ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->latest()
            ->limit(3)
            ->get();

        return view('reporting.index', [
            'children' => $children,
            'activeChild' => $activeChild,
            'reports' => $reports,
            'screenings' => $screenings,
            'routines' => $routines,
            'latestReport' => $latestReport,
            'activeRiskLevel' => $activeRiskLevel,
            'activeRiskScore' => $activeRiskScore,
            'activeNextStep' => $activeNextStep,
            'routineRate' => $routineRate,
            'unreadCount' => $unreadCount,
            'recentNotifications' => $recentNotifications,
            'moduleLinks' => $this->adapter->getModuleLinks(),
        ]);
    }

    public function create(Request $request): View
    {
        $children = $this->adapter->getChildren();
        $activeChild = $this->resolveActiveChild($request);
        $screenings = $this->adapter->getScreeningsForChild($activeChild['id']);
        $routines = $this->adapter->getRoutineLogsForChild($activeChild['id']);

        $unreadCount = ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->where('is_read', false)
            ->count();

        return view('reporting.create', [
            'children' => $children,
            'activeChild' => $activeChild,
            'screenings' => $screenings,
            'routines' => $routines,
            'unreadCount' => $unreadCount,
            'moduleLinks' => $this->adapter->getModuleLinks(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $activeChild = $this->resolveActiveChild($request);
        $screenings = $this->adapter->getScreeningsForChild($activeChild['id']);
        $routines = $this->adapter->getRoutineLogsForChild($activeChild['id']);

        $validated = $this->validateReportRequest($request);

        $selectedScreeningIds = array_values(array_map('intval', $validated['selected_screening_ids'] ?? []));
        $selectedRoutineIds = array_values(array_map('intval', $validated['selected_routine_ids'] ?? []));

        if (count($selectedScreeningIds) === 0 && count($selectedRoutineIds) === 0) {
            return back()
                ->withInput()
                ->withErrors(['selection' => 'Select at least one M-CHAT-R screening result or daily routine log to include in the report.']);
        }

        $screeningSnapshots = array_values(array_filter(
            $screenings,
            fn (array $item) => in_array((int) $item['id'], $selectedScreeningIds, true)
        ));
        $routineSnapshots = array_values(array_filter(
            $routines,
            fn (array $item) => in_array((int) $item['id'], $selectedRoutineIds, true)
        ));

        [$riskScore, $riskLevel, $confidenceLevel] = $this->deriveRiskMetadata(
            $screeningSnapshots,
            $validated['risk_level'] ?? null,
            $validated['confidence_level'] ?? null
        );

        $report = Report::create([
            'user_id' => $request->user()?->id,
            'child_id' => $activeChild['id'],
            'child_name' => $activeChild['name'],
            'child_mykid' => $activeChild['mykid'],
            'child_age_months' => $activeChild['age_months'],
            'title' => $validated['title'],
            'report_date' => $validated['report_date'],
            'selected_screening_ids' => $selectedScreeningIds,
            'selected_routine_ids' => $selectedRoutineIds,
            'screening_snapshots' => $screeningSnapshots,
            'routine_snapshots' => $routineSnapshots,
            'risk_score' => $riskScore,
            'risk_level' => $riskLevel,
            'confidence_level' => $confidenceLevel,
            'next_step_action' => Report::nextStepActionForRisk($riskLevel),
            'child_situation_notes' => $validated['child_situation_notes'],
            'reviewer_notes' => $validated['reviewer_notes'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('reporting.show', $report)
            ->with('success', "Report \"{$report->title}\" was created and saved with {$report->risk_level} risk routing.");
    }

    public function show(Request $request, Report $report): View
    {
        $request->session()->put('reporting_active_child_id', $report->child_id);

        $children = $this->adapter->getChildren();
        $activeChild = $this->adapter->findChild($report->child_id);
        $reportNotifications = $report->notifications()->latest()->get();

        $unreadCount = ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->where('is_read', false)
            ->count();

        return view('reporting.show', [
            'children' => $children,
            'activeChild' => $activeChild,
            'report' => $report,
            'reportNotifications' => $reportNotifications,
            'unreadCount' => $unreadCount,
            'moduleLinks' => $this->adapter->getModuleLinks(),
        ]);
    }

    public function edit(Request $request, Report $report): View
    {
        $request->session()->put('reporting_active_child_id', $report->child_id);

        $children = $this->adapter->getChildren();
        $activeChild = $this->adapter->findChild($report->child_id);
        $screenings = $this->adapter->getScreeningsForChild($activeChild['id']);
        $routines = $this->adapter->getRoutineLogsForChild($activeChild['id']);

        $unreadCount = ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->where('is_read', false)
            ->count();

        return view('reporting.edit', [
            'children' => $children,
            'activeChild' => $activeChild,
            'report' => $report,
            'screenings' => $screenings,
            'routines' => $routines,
            'unreadCount' => $unreadCount,
            'moduleLinks' => $this->adapter->getModuleLinks(),
        ]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $activeChild = $this->adapter->findChild($report->child_id);
        $screenings = $this->adapter->getScreeningsForChild($activeChild['id']);
        $routines = $this->adapter->getRoutineLogsForChild($activeChild['id']);

        $validated = $this->validateReportRequest($request);

        $selectedScreeningIds = array_values(array_map('intval', $validated['selected_screening_ids'] ?? []));
        $selectedRoutineIds = array_values(array_map('intval', $validated['selected_routine_ids'] ?? []));

        if (count($selectedScreeningIds) === 0 && count($selectedRoutineIds) === 0) {
            return back()
                ->withInput()
                ->withErrors(['selection' => 'Select at least one M-CHAT-R screening result or daily routine log to include in the report.']);
        }

        $screeningSnapshots = array_values(array_filter(
            $screenings,
            fn (array $item) => in_array((int) $item['id'], $selectedScreeningIds, true)
        ));
        $routineSnapshots = array_values(array_filter(
            $routines,
            fn (array $item) => in_array((int) $item['id'], $selectedRoutineIds, true)
        ));

        $previousRisk = $report->risk_level;
        $previousStatus = $report->status;

        [$riskScore, $riskLevel, $confidenceLevel] = $this->deriveRiskMetadata(
            $screeningSnapshots,
            $validated['risk_level'] ?? null,
            $validated['confidence_level'] ?? $report->confidence_level
        );

        $nextStepAction = Report::nextStepActionForRisk($riskLevel);

        $report->update([
            'title' => $validated['title'],
            'report_date' => $validated['report_date'],
            'selected_screening_ids' => $selectedScreeningIds,
            'selected_routine_ids' => $selectedRoutineIds,
            'screening_snapshots' => $screeningSnapshots,
            'routine_snapshots' => $routineSnapshots,
            'risk_score' => $riskScore,
            'risk_level' => $riskLevel,
            'confidence_level' => $confidenceLevel,
            'next_step_action' => $nextStepAction,
            'child_situation_notes' => $validated['child_situation_notes'],
            'reviewer_notes' => $validated['reviewer_notes'] ?? null,
            'status' => $validated['status'],
        ]);

        // Mandatory Note 2 hook: notify parent whenever a report is updated
        $escalated = $previousRisk === 'Low' && in_array($riskLevel, ['Moderate', 'High'], true);
        $changeParts = [];
        if ($previousRisk !== $riskLevel) {
            $changeParts[] = "risk tier updated from {$previousRisk} to {$riskLevel}";
        }
        if ($previousStatus !== $validated['status']) {
            $changeParts[] = "status changed to {$validated['status']}";
        }
        if (! empty($validated['reviewer_notes'])) {
            $changeParts[] = 'professional/reviewer notes included';
        }
        $changeSummary = count($changeParts) > 0
            ? implode('; ', $changeParts).'. '
            : 'Report details, logs, or child situation notes were revised. ';

        ReportNotification::create([
            'report_id' => $report->id,
            'child_id' => $report->child_id,
            'type' => $escalated ? 'pathway_escalated' : 'report_updated',
            'title' => $escalated
                ? "Pathway Escalated: {$report->title}"
                : "Report Updated: {$report->title}",
            'message' => "{$changeSummary}Active next step for {$report->child_name}: {$nextStepAction}.",
            'is_read' => false,
        ]);

        return redirect()
            ->route('reporting.show', $report)
            ->with('success', "Report \"{$report->title}\" updated and a parent notification has been sent.");
    }

    public function destroy(Report $report): RedirectResponse
    {
        $title = $report->title;
        $report->delete();

        return redirect()
            ->route('reporting.index')
            ->with('success', "Report \"{$title}\" was deleted.");
    }

    public function history(Request $request): View
    {
        $children = $this->adapter->getChildren();
        $activeChild = $this->resolveActiveChild($request);
        $screenings = $this->adapter->getScreeningsForChild($activeChild['id']);

        $riskFilter = $request->query('risk');
        $search = trim((string) $request->query('q', ''));

        $reportsQuery = Report::query()
            ->where('child_id', $activeChild['id'])
            ->latest('report_date')
            ->latest('id');

        if (in_array($riskFilter, Report::RISK_LEVELS, true)) {
            $reportsQuery->where('risk_level', $riskFilter);
        }

        if ($search !== '') {
            $reportsQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('child_situation_notes', 'like', "%{$search}%")
                    ->orWhere('next_step_action', 'like', "%{$search}%");
            });
        }

        $reports = $reportsQuery->get();

        $unreadCount = ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->where('is_read', false)
            ->count();

        return view('reporting.history', [
            'children' => $children,
            'activeChild' => $activeChild,
            'screenings' => $screenings,
            'reports' => $reports,
            'riskFilter' => $riskFilter,
            'search' => $search,
            'unreadCount' => $unreadCount,
            'moduleLinks' => $this->adapter->getModuleLinks(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $children = $this->adapter->getChildren();
        $activeChild = $this->resolveActiveChild($request);

        $notifications = ReportNotification::query()
            ->with('report')
            ->where('child_id', $activeChild['id'])
            ->latest()
            ->get();

        $unreadCount = $notifications->where('is_read', false)->count();

        return view('reporting.notifications', [
            'children' => $children,
            'activeChild' => $activeChild,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'moduleLinks' => $this->adapter->getModuleLinks(),
        ]);
    }

    public function toggleNotificationRead(ReportNotification $notification): RedirectResponse
    {
        $nextRead = ! $notification->is_read;
        $notification->update([
            'is_read' => $nextRead,
            'read_at' => $nextRead ? now() : null,
        ]);

        return back()->with('success', $nextRead ? 'Notification marked as read.' : 'Notification marked as unread.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $activeChild = $this->resolveActiveChild($request);

        ReportNotification::query()
            ->where('child_id', $activeChild['id'])
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications for '.$activeChild['name'].' marked as read.');
    }

    public function destroyNotification(ReportNotification $notification): RedirectResponse
    {
        $notification->delete();

        return back()->with('success', 'Notification deleted.');
    }

    public function switchChild(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'child_id' => ['required', 'integer'],
        ]);

        $child = $this->adapter->findChild((int) $validated['child_id']);
        $request->session()->put('reporting_active_child_id', $child['id']);

        return redirect()
            ->route('reporting.index')
            ->with('success', "Switched active child context to {$child['name']}.");
    }

    public function resetDemo(): RedirectResponse
    {
        ReportNotification::query()->delete();
        Report::query()->delete();
        (new ReportingSeeder)->run();

        return redirect()
            ->route('reporting.index')
            ->with('success', 'Demo reports and notifications have been reset to sample presentation data.');
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveActiveChild(Request $request): array
    {
        $requestedId = $request->query('child_id');
        if (is_numeric($requestedId)) {
            $child = $this->adapter->findChild((int) $requestedId);
            $request->session()->put('reporting_active_child_id', $child['id']);

            return $child;
        }

        $sessionChildId = $request->session()->get('reporting_active_child_id');

        return $this->adapter->findChild(is_numeric($sessionChildId) ? (int) $sessionChildId : null);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateReportRequest(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'report_date' => ['required', 'date'],
            'selected_screening_ids' => ['nullable', 'array'],
            'selected_screening_ids.*' => ['integer'],
            'selected_routine_ids' => ['nullable', 'array'],
            'selected_routine_ids.*' => ['integer'],
            'risk_level' => ['nullable', 'string', Rule::in(['auto', ...Report::RISK_LEVELS])],
            'confidence_level' => ['nullable', 'string', Rule::in(Report::CONFIDENCE_LEVELS)],
            'status' => ['required', 'string', Rule::in(Report::STATUSES)],
            'child_situation_notes' => ['required', 'string', 'min:10', 'max:3000'],
            'reviewer_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'title.required' => 'Enter a descriptive title for this report.',
            'child_situation_notes.required' => 'Please explain the child\'s current situation to include inside the report.',
            'child_situation_notes.min' => 'Please write at least 10 characters explaining the child\'s situation.',
        ]);
    }

    /**
     * Derive persisted risk score, risk tier, and confidence from selected screenings
     * (using the highest risk score among selected screenings when set to auto).
     *
     * @param  array<int, array<string, mixed>>  $screeningSnapshots
     * @return array{0: ?int, 1: string, 2: string}
     */
    private function deriveRiskMetadata(array $screeningSnapshots, ?string $requestedRisk, ?string $requestedConfidence): array
    {
        $highestScore = null;
        $derivedConfidence = 'Moderate';

        foreach ($screeningSnapshots as $screening) {
            $score = isset($screening['score']) ? (int) $screening['score'] : null;
            if ($score !== null && ($highestScore === null || $score > $highestScore)) {
                $highestScore = $score;
                $derivedConfidence = (string) ($screening['confidence_level'] ?? 'High');
            }
        }

        $riskLevel = ($requestedRisk && $requestedRisk !== 'auto' && in_array($requestedRisk, Report::RISK_LEVELS, true))
            ? $requestedRisk
            : Report::riskLevelFromScore($highestScore);

        $confidenceLevel = ($requestedConfidence && in_array($requestedConfidence, Report::CONFIDENCE_LEVELS, true))
            ? $requestedConfidence
            : $derivedConfidence;

        return [$highestScore, $riskLevel, $confidenceLevel];
    }
}
