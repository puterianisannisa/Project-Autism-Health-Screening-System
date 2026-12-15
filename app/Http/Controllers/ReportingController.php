<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Models\Report;
use App\Models\ReportChild;
use App\Models\ReportNotification;
use App\Services\ReportWriter;
use Database\Seeders\ReportingSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ReportingController extends Controller
{
    public function __construct(
        private readonly ReportWriter $writer
    ) {}

    public function index(Request $request): View
    {
        $children = ReportChild::query()->orderBy('id')->get();
        $activeChild = $this->resolveActiveChild($request, $children);

        if ($activeChild === null) {
            return view('reporting.empty', [
                'children' => $children,
                'activeChild' => null,
                'unreadCount' => 0,
                'moduleLinks' => $this->moduleLinks(),
            ]);
        }

        $screenings = $activeChild->screenings()->latest('screening_date')->get();
        $routines = $activeChild->routines()->orderBy('scheduled_time')->get();

        $reports = $activeChild->reports()
            ->withCount(['screenings', 'routines'])
            ->latest('report_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $latestReport = $activeChild->reports()
            ->latest('report_date')
            ->latest('id')
            ->first();

        $latestScreening = $screenings->first();
        $activeRiskLevel = $latestReport?->risk_level ?? ($latestScreening?->risk_level ?? 'Low');
        $activeRiskScore = $latestReport?->risk_score ?? $latestScreening?->score;
        $activeNextStep = $latestReport?->next_step_action ?? Report::nextStepActionForRisk($activeRiskLevel);

        $doneRoutines = $routines->where('status', 'Done')->count();
        $routineRate = $routines->isNotEmpty()
            ? (int) round(($doneRoutines / $routines->count()) * 100)
            : 0;

        $unreadCount = $activeChild->notifications()->where('is_read', false)->count();
        $recentNotifications = $activeChild->notifications()->latest()->limit(3)->get();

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
            'moduleLinks' => $this->moduleLinks($latestReport),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $children = ReportChild::query()->orderBy('id')->get();
        $activeChild = $this->resolveActiveChild($request, $children);

        if ($activeChild === null) {
            return to_route('reporting.index')
                ->with('success', 'Seed sample child records first to build a report.');
        }

        return view('reporting.create', [
            'children' => $children,
            'activeChild' => $activeChild,
            'screenings' => $activeChild->screenings()->latest('screening_date')->get(),
            'routines' => $activeChild->routines()->orderBy('scheduled_time')->get(),
            'unreadCount' => $activeChild->notifications()->where('is_read', false)->count(),
            'moduleLinks' => $this->moduleLinks($activeChild->reports()->latest('report_date')->latest('id')->first()),
        ]);
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $children = ReportChild::query()->orderBy('id')->get();
        $activeChild = $this->resolveActiveChild($request, $children);

        if ($activeChild === null) {
            return to_route('reporting.index');
        }

        $report = $this->writer->create($activeChild, $request->validated(), $request->user()?->id);

        return to_route('reporting.show', $report)
            ->with('success', "Report \"{$report->title}\" was created and saved with {$report->risk_level} risk routing.");
    }

    public function show(Request $request, Report $report): View
    {
        $report->loadMissing(['child', 'screenings', 'routines', 'notifications' => fn ($q) => $q->latest()]);
        $activeChild = $report->child;
        $request->session()->put('reporting_active_child_id', $activeChild->id);

        $children = ReportChild::query()->orderBy('id')->get();

        return view('reporting.show', [
            'children' => $children,
            'activeChild' => $activeChild,
            'report' => $report,
            'unreadCount' => $activeChild->notifications()->where('is_read', false)->count(),
            'moduleLinks' => $this->moduleLinks($report),
        ]);
    }

    public function edit(Request $request, Report $report): View
    {
        $report->loadMissing(['child', 'screenings', 'routines']);
        $activeChild = $report->child;
        $request->session()->put('reporting_active_child_id', $activeChild->id);

        $children = ReportChild::query()->orderBy('id')->get();

        return view('reporting.edit', [
            'children' => $children,
            'activeChild' => $activeChild,
            'report' => $report,
            'screenings' => $activeChild->screenings()->latest('screening_date')->get(),
            'routines' => $activeChild->routines()->orderBy('scheduled_time')->get(),
            'unreadCount' => $activeChild->notifications()->where('is_read', false)->count(),
            'moduleLinks' => $this->moduleLinks($report),
        ]);
    }

    public function update(UpdateReportRequest $request, Report $report): RedirectResponse
    {
        $report = $this->writer->update($report, $request->validated());

        return to_route('reporting.show', $report)
            ->with('success', "Report \"{$report->title}\" updated and a parent notification has been sent.");
    }

    public function destroy(Report $report): RedirectResponse
    {
        $title = $report->title;
        $report->delete();

        return to_route('reporting.index')
            ->with('success', "Report \"{$title}\" was deleted.");
    }

    public function confirmDelete(Request $request, Report $report): View
    {
        $report->loadMissing(['child'])->loadCount(['screenings', 'routines']);
        $activeChild = $report->child;
        $request->session()->put('reporting_active_child_id', $activeChild->id);

        return view('reporting.confirm-delete', [
            'children' => ReportChild::query()->orderBy('id')->get(),
            'activeChild' => $activeChild,
            'report' => $report,
            'unreadCount' => $activeChild->notifications()->where('is_read', false)->count(),
            'moduleLinks' => $this->moduleLinks($report),
        ]);
    }

    public function navigatorHandoff(Request $request, Report $report): View|RedirectResponse
    {
        if (Route::has('navigator.page')) {
            return redirect()->route('navigator.page', 'overview');
        }

        $report->loadMissing(['child', 'screenings', 'routines']);
        $activeChild = $report->child;
        $request->session()->put('reporting_active_child_id', $activeChild->id);

        return view('reporting.handoff', [
            'children' => ReportChild::query()->orderBy('id')->get(),
            'activeChild' => $activeChild,
            'report' => $report,
            'unreadCount' => $activeChild->notifications()->where('is_read', false)->count(),
            'moduleLinks' => $this->moduleLinks($report),
        ]);
    }

    public function history(Request $request): View|RedirectResponse
    {
        $children = ReportChild::query()->orderBy('id')->get();
        $activeChild = $this->resolveActiveChild($request, $children);

        if ($activeChild === null) {
            return to_route('reporting.index');
        }

        $riskFilter = (string) $request->query('risk', '');
        $search = trim((string) $request->query('q', ''));

        $reports = $activeChild->reports()
            ->when(in_array($riskFilter, Report::RISK_LEVELS, true), fn ($q) => $q->where('risk_level', $riskFilter))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('child_situation_notes', 'like', "%{$search}%")
                    ->orWhere('next_step_action', 'like', "%{$search}%");
            }))
            ->latest('report_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('reporting.history', [
            'children' => $children,
            'activeChild' => $activeChild,
            'screenings' => $activeChild->screenings()->latest('screening_date')->get(),
            'reports' => $reports,
            'riskFilter' => $riskFilter,
            'search' => $search,
            'unreadCount' => $activeChild->notifications()->where('is_read', false)->count(),
            'moduleLinks' => $this->moduleLinks($activeChild->reports()->latest('report_date')->latest('id')->first()),
        ]);
    }

    public function notifications(Request $request): View|RedirectResponse
    {
        $children = ReportChild::query()->orderBy('id')->get();
        $activeChild = $this->resolveActiveChild($request, $children);

        if ($activeChild === null) {
            return to_route('reporting.index');
        }

        $notifications = $activeChild->notifications()
            ->with('report')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $unreadCount = $activeChild->notifications()->where('is_read', false)->count();

        return view('reporting.notifications', [
            'children' => $children,
            'activeChild' => $activeChild,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'moduleLinks' => $this->moduleLinks($activeChild->reports()->latest('report_date')->latest('id')->first()),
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
        $children = ReportChild::query()->orderBy('id')->get();
        $activeChild = $this->resolveActiveChild($request, $children);

        if ($activeChild !== null) {
            $activeChild->notifications()
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroyNotification(ReportNotification $notification): RedirectResponse
    {
        $notification->delete();

        return back()->with('success', 'Notification deleted.');
    }

    public function switchChild(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'child_id' => ['required', 'integer', 'exists:report_children,id'],
        ]);

        $child = ReportChild::findOrFail($validated['child_id']);
        $request->session()->put('reporting_active_child_id', $child->id);

        return to_route('reporting.index')
            ->with('success', "Switched active child context to {$child->full_name}.");
    }

    public function resetDemo(): RedirectResponse
    {
        ReportNotification::query()->delete();
        Report::query()->delete();
        ReportChild::query()->delete();
        (new ReportingSeeder)->run();

        return to_route('reporting.index')
            ->with('success', 'Demo reports and notifications have been reset to sample presentation data.');
    }

    /**
     * @param  Collection<int, ReportChild>  $children
     */
    private function resolveActiveChild(Request $request, $children): ?ReportChild
    {
        if ($children->isEmpty()) {
            return null;
        }

        $requestedId = $request->query('child_id');
        if (is_numeric($requestedId)) {
            $match = $children->firstWhere('id', (int) $requestedId);
            if ($match !== null) {
                $request->session()->put('reporting_active_child_id', $match->id);

                return $match;
            }
        }

        $sessionChildId = $request->session()->get('reporting_active_child_id');
        if (is_numeric($sessionChildId)) {
            $match = $children->firstWhere('id', (int) $sessionChildId);
            if ($match !== null) {
                return $match;
            }
        }

        return $children->first();
    }

    /**
     * @return array<string, array{label: string, url: ?string}>
     */
    private function moduleLinks(?Report $contextReport = null): array
    {
        $navigatorUrl = Route::has('navigator.page')
            ? route('navigator.page', 'overview')
            : ($contextReport ? route('reporting.navigator-handoff', $contextReport) : null);

        return [
            'profile' => [
                'label' => 'Profile',
                'url' => Route::has('profile.index') ? route('profile.index') : null,
            ],
            'screening' => [
                'label' => 'Screening',
                'url' => Route::has('screening.index') ? route('screening.index') : null,
            ],
            'daily_routine' => [
                'label' => 'Daily Routine',
                'url' => Route::has('daily-routines.index') ? route('daily-routines.index') : null,
            ],
            'navigator' => [
                'label' => 'Next-Step Navigator',
                'url' => $navigatorUrl,
            ],
        ];
    }
}
