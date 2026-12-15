@php
    $isEdit = isset($report);
    $selectedScreenings = collect(old('selected_screening_ids', $isEdit ? ($report->selected_screening_ids ?? []) : (isset($screenings[0]) ? [$screenings[0]['id']] : [])))
        ->map(fn ($id) => (int) $id)
        ->all();
    $selectedRoutines = collect(old('selected_routine_ids', $isEdit ? ($report->selected_routine_ids ?? []) : array_map(fn ($r) => $r['id'], array_slice($routines, 0, 2))))
        ->map(fn ($id) => (int) $id)
        ->all();
    $currentRiskOption = old('risk_level', $isEdit ? $report->risk_level : 'auto');
    $currentConfidence = old('confidence_level', $isEdit ? $report->confidence_level : 'High');
    $currentStatus = old('status', $isEdit ? $report->status : 'Finalized');
@endphp

<form id="report-builder-form" method="POST" action="{{ $formAction }}" aria-labelledby="form-heading">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    @if($isEdit)
        <div class="flash-banner flash-info" role="note">
            <strong>Automatic Parent Alert:</strong>
            <span>Saving changes to this report will automatically generate a <strong>Report Updated</strong> notification in the Notification Center.</span>
        </div>
    @endif

    {{-- Section 1: Report Header --}}
    <fieldset class="form-section">
        <legend>1. Report Details &amp; Child Context</legend>
        <p class="muted" style="margin: 0 0 14px;">
            Active Child: <strong>{{ $activeChild['name'] }}</strong> (MyKid {{ $activeChild['mykid'] }} · {{ $activeChild['age_months'] }} months)
        </p>

        <div class="form-grid">
            <div class="field">
                <label for="title">Report Title <span aria-hidden="true">*</span></label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="{{ old('title', $isEdit ? $report->title : now()->format('F Y').' Screening & Routine Report') }}"
                    required
                    maxlength="160"
                    @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @error('title')
                    <span id="title-error" class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="report_date">Report Date <span aria-hidden="true">*</span></label>
                <input
                    type="date"
                    id="report_date"
                    name="report_date"
                    value="{{ old('report_date', $isEdit ? $report->report_date->format('Y-m-d') : now()->toDateString()) }}"
                    required
                    @error('report_date') aria-invalid="true" aria-describedby="date-error" @enderror>
                @error('report_date')
                    <span id="date-error" class="field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </fieldset>

    {{-- Section 2: Selectable Screening Results & Daily Routine Logs --}}
    <fieldset class="form-section">
        <legend>2. Select Screening Results &amp; Daily Routine Logs</legend>
        <p class="muted" style="margin: 0 0 8px;">
            Choose at least one M-CHAT-R screening result or daily routine completion log to compile into this report.
            <strong id="selection-live-count" aria-live="polite" style="color: var(--brand-forest-dark);"></strong>
        </p>

        @error('selection')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror

        <h3 style="margin-top: 14px;">M-CHAT-R Screening Results (Module 2)</h3>
        @if(count($screenings) === 0)
            <p class="muted">No screening results available yet for {{ $activeChild['name'] }}.</p>
        @else
            <div class="choice-grid">
                @foreach($screenings as $screening)
                    @php
                        $sId = (int) $screening['id'];
                        $sRiskClass = strtolower($screening['risk_level']);
                    @endphp
                    <label class="choice-card" for="screening-{{ $sId }}">
                        <input
                            type="checkbox"
                            id="screening-{{ $sId }}"
                            name="selected_screening_ids[]"
                            value="{{ $sId }}"
                            @checked(in_array($sId, $selectedScreenings, true))>
                        <span class="choice-body">
                            <span class="choice-title">
                                <span>{{ \Carbon\Carbon::parse($screening['date'])->format('d M Y') }} · Score {{ $screening['score'] }}/20</span>
                                <span class="risk-pill {{ $sRiskClass }}">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $screening['risk_level'] }}
                                </span>
                            </span>
                            <span class="choice-desc">
                                Confidence: <strong>{{ $screening['confidence_level'] }}</strong> · {{ $screening['summary'] }}
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif

        <h3 style="margin-top: 22px;">Daily Routine Completion Logs (Module 4)</h3>
        @if(count($routines) === 0)
            <p class="muted">No daily routine logs available yet for {{ $activeChild['name'] }}.</p>
        @else
            <div class="choice-grid">
                @foreach($routines as $routine)
                    @php
                        $rId = (int) $routine['id'];
                        $rStatusClass = strtolower($routine['status']);
                    @endphp
                    <label class="choice-card" for="routine-{{ $rId }}">
                        <input
                            type="checkbox"
                            id="routine-{{ $rId }}"
                            name="selected_routine_ids[]"
                            value="{{ $rId }}"
                            @checked(in_array($rId, $selectedRoutines, true))>
                        <span class="choice-body">
                            <span class="choice-title">
                                <span>{{ $routine['title'] }}</span>
                                <span class="status-chip {{ $rStatusClass }}">{{ $routine['status'] }}</span>
                            </span>
                            <span class="choice-desc">
                                {{ $routine['category'] }} · {{ $routine['scheduled_time'] }} ({{ $routine['date'] }})
                                @if(!empty($routine['notes']))
                                    — {{ $routine['notes'] }}
                                @endif
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
    </fieldset>

    {{-- Section 3: Child Situation Notes & Risk Routing --}}
    <fieldset class="form-section">
        <legend>3. Child Situation Explanation &amp; Risk Routing</legend>

        <div class="field">
            <label for="child_situation_notes">Explain Child's Current Situation (Included in Report) <span aria-hidden="true">*</span></label>
            <textarea
                id="child_situation_notes"
                name="child_situation_notes"
                required
                minlength="10"
                maxlength="3000"
                aria-describedby="situation-hint @error('child_situation_notes') situation-error @enderror"
                @error('child_situation_notes') aria-invalid="true" @enderror>{{ old('child_situation_notes', $isEdit ? $report->child_situation_notes : '') }}</textarea>
            <span id="situation-hint" class="field-hint">
                Describe daily behaviors, communication moments, sensory triggers, or questions for professionals (minimum 10 characters).
            </span>
            @error('child_situation_notes')
                <span id="situation-error" class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="risk_level">Persisted Risk Level (Routes Next-Step Navigator)</label>
                <select id="risk_level" name="risk_level" aria-describedby="risk-hint">
                    <option value="auto" @selected($currentRiskOption === 'auto')>Auto-calculate from selected M-CHAT-R screening(s)</option>
                    @foreach(\App\Models\Report::RISK_LEVELS as $level)
                        <option value="{{ $level }}" @selected($currentRiskOption === $level)>
                            {{ $level }} Risk — {{ \App\Models\Report::nextStepActionForRisk($level) }}
                        </option>
                    @endforeach
                </select>
                <span id="risk-hint" class="field-hint">
                    Low &rarr; Rescreening &amp; Observation · Moderate/High &rarr; Professional Documentation &amp; Referral.
                </span>
            </div>

            <div class="field">
                <label for="confidence_level">Screening Confidence Indicator</label>
                <select id="confidence_level" name="confidence_level">
                    @foreach(\App\Models\Report::CONFIDENCE_LEVELS as $conf)
                        <option value="{{ $conf }}" @selected($currentConfidence === $conf)>{{ $conf }} Confidence</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="status">Report Status <span aria-hidden="true">*</span></label>
                <select id="status" name="status" required>
                    @foreach(\App\Models\Report::STATUSES as $statusOption)
                        <option value="{{ $statusOption }}" @selected($currentStatus === $statusOption)>{{ $statusOption }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="reviewer_notes">Professional / NGO Recommendation Notes (Optional)</label>
                <textarea
                    id="reviewer_notes"
                    name="reviewer_notes"
                    style="min-height: 92px;"
                    maxlength="2000"
                    aria-describedby="reviewer-hint">{{ old('reviewer_notes', $isEdit ? $report->reviewer_notes : '') }}</textarea>
                <span id="reviewer-hint" class="field-hint">
                    Optional guidance added by an NGO/Clinic reviewer or parent follow-up summary.
                </span>
            </div>
        </div>
    </fieldset>

    <div class="actions-row" style="justify-content: flex-end;">
        <a href="{{ $isEdit ? route('reporting.show', $report) : route('reporting.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $isEdit ? 'Save Changes & Notify Parent' : 'Save & Generate Report' }}
        </button>
    </div>
</form>
