<?php

namespace App\Http\Controllers;

use App\Models\MChatRQuestion;
use App\Models\Report;
use App\Models\ScreeningResponse;
use App\Models\ScreeningSession;
use App\Services\FamilyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScreeningController extends Controller
{
    // READ : shows  alist of all screening session,newest first
    public function index(): View
    {
        $sessions = ScreeningSession::where('child_id', session('child_id'))->whereNull('archived_at')->orderByDesc('screening_id')->get();

        return view('screening.index', ['sessions' => $sessions]);
    }

    // CREATE, part 1 : show the empty form

    public function create(): View
    {
        $questions = MChatRQuestion::orderBy('q_no')->get();

        return view('screening.create', compact('questions'));
    }

    // CREATE, part 2: check the submitted form, then save a new row.

    public function store(Request $request): RedirectResponse
    {
        // Check if the user clicked submit and calculate score  or save draft
        $rawAction = $request->input('action');
        $answers = $request->input('answers', []);
        abort_unless(is_array($answers), 422);
        $isCompleting = in_array($rawAction, ['submit', 'complete'], true) || count($answers) === 20;

        if (is_array($answers) && array_diff(array_keys($answers), range(1, 20))) {
            abort(422);
        }
        $data = $request->validate([
            'answers' => $isCompleting
                ? ['required', 'array', 'size:20']// all must complete to save
                : ['required', 'array', 'min:1'], // or partial answers to save
            'answers.*' => ['required', 'in:0,1'],
        ], [
            'answers.required' => 'Please answer at least one question before saving.',
            'answers.size' => 'Please answer all 20 M CHAT R questions before submitting.',
        ]);

        return DB::transaction(function () use ($data, $isCompleting): RedirectResponse {
            $session = ScreeningSession::create(['child_id' => session('child_id'),
                'screening_date' => now()->toDateString(),
                'completion_status' => $isCompleting ? 'completed' : 'in_progress',
                'total_score' => 0,
                'risk_level' => null,
            ]);

            // Save response and compute the total score and risk level
            $this->saveResponseAndCalculate($session, $data['answers'], $isCompleting);

            if ($isCompleting) {
                return to_route('reporting.show', FamilyData::generate($session))->with('success', 'Screening completed and risk score calculated');
            }

            return to_route('screening.show', $session)->with('success', 'Draft saved.You can continue answering anytime.');
        });
    }

    // READ: show one screening session result and its recorded responses
    public function show(ScreeningSession $session): View
    {
        $session->load(['responses.question']);

        return view('screening.show', ['session' => $session]);
    }

    // UPDATE, part 1: show the form filled with the saved values.
    public function edit(ScreeningSession $session): View|RedirectResponse
    {
        if ($session->completion_status === 'completed') {
            return to_route('screening.show', $session)
                ->with('info', 'Completed screening sessions are locked and cannot be edited.');
        }

        $session->load('responses');
        $questions = MChatRQuestion::orderBy('q_no')->get();
        $existingAnswers = $session->responses->pluck('answer', 'q_no');

        return view('screening.edit', [
            'session' => $session,
            'questions' => $questions,
            'existingAnswers' => $existingAnswers,
        ]);
    }

    // UPDATE, part 2: check the submitted form, then change the row.
    public function update(Request $request, ScreeningSession $session): RedirectResponse
    {
        if ($session->completion_status === 'completed') {
            return to_route('screening.show', $session)->with('info', 'Completed screening sessions are locked and cannot be edited.');
        }

        $rawAction = $request->input('action');
        $answers = $request->input('answers', []);
        abort_unless(is_array($answers), 422);
        $isCompleting = in_array($rawAction, ['submit', 'complete'], true) || count($answers) === 20;

        if (is_array($answers) && array_diff(array_keys($answers), range(1, 20))) {
            abort(422);
        }
        $data = $request->validate([
            'answers' => $isCompleting
                ? ['required', 'array', 'size:20']// all must complete to save
                : ['required', 'array', 'min:1'], // or partial answers to save
            'answers.*' => ['required', 'in:0,1'],
        ], [
            'answers.required' => 'Please answer at least one question before saving.',
            'answers.size' => 'Please answer all 20 M CHAT R questions before submitting.',
        ]);

        return DB::transaction(function () use ($session, $data, $isCompleting): RedirectResponse {
            $this->saveResponseAndCalculate($session, $data['answers'], $isCompleting);
            if ($session->completion_status === 'completed') {
                return to_route('reporting.show', FamilyData::generate($session))->with('success', 'Report ready.');
            }

            return to_route('screening.edit', $session)->with('success', 'Draft answers updated.');
        });

    }

    // DELETE: remove the row, then go back to the list.
    public function destroy(ScreeningSession $session): RedirectResponse
    {
        if ($session->completion_status === 'completed') {
            $session->forceFill(['archived_at' => now()])->save();

            return to_route('screening.index')->with('success', 'Archived. Your report remains in history.');
        }
        $session->delete();

        return to_route('screening.index')->with('success', 'Screening session deleted.');
    }

    // save or update each answered question and compute the total score and risk level
    private function saveResponseAndCalculate(ScreeningSession $session, array $answers, bool $markCompleted): void
    {
        // Store or update each answered question in screening response
        foreach ($answers as $qNo => $rawAnswer) {
            ScreeningResponse::updateOrCreate(
                [
                    'screening_id' => $session->screening_id,
                    'q_no' => (int) $qNo,
                ], [
                    'answer' => (bool) ((int) $rawAnswer),
                ]
            );
        }

        $responses = ScreeningResponse::with('question')->where('screening_id', $session->screening_id)->get();

        $totalScore = 0;

        foreach ($responses as $response) {
            if ($response->question && $response->question->isRiskyAnswer((bool) $response->answer)) {
                $totalScore++;
            }
        }

        $isComplete = $markCompleted || $responses->count() === 20;

        $riskLevel = Report::riskLevelFromScore($totalScore);
        $session->update([
            'total_score' => $totalScore,
            'risk_level' => $isComplete ? $riskLevel : null,
            'completion_status' => $isComplete ? 'completed' : 'in_progress',
        ]);
    }
}
