@php
    $isEdit = isset($report);
    $selectedScreenings = collect(old(
        'screening_ids',
        $isEdit ? $report->screenings->pluck('id')->all() : ($screenings->first() ? [$screenings->first()->id] : [])
    ))->map(fn ($id) => (int) $id)->all();

    $selectedRoutines = collect(old(
        'routine_ids',
        $isEdit ? $report->routines->pluck('id')->all() : $routines->take(2)->pluck('id')->all()
    ))->map(fn ($id) => (int) $id)->all();

    $currentRiskOption = old('risk_level', $isEdit ? 'auto' : 'auto');
    $currentStatus = old('status', $isEdit ? $report->status : 'Finalized');
@endphp

<form method="POST" action="{{ $formAction }}" class="sheet form-sheet" aria-labelledby="form-heading">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    @if($isEdit)
        <div class="sheet-pad" style="padding-bottom: 0;">
            <div class="flash-banner flash-info" role="note" style="margin-bottom: 0;">
                <strong>Automatic Parent Alert:</strong> Saving changes to this report will automatically send a <strong>Report Updated</strong> notification to the parent.
            </div>
        </div>
    @endif

    {{-- Step 1: Title --}}
    <fieldset class="form-part">
        <legend>1. Report Title</legend>
        <p class="muted" style="margin: 0 0 14px;">
            Active Child: <strong>{{ $activeChild->full_name }}</strong> · MyKid {{ $activeChild->mykid_num }} · {{ $activeChild->age_months }} months
        </p>

        <div class="field" style="margin-block-end: 0;">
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
    </fieldset>

    {{-- Step 2: Select Screening Results & Daily Routine Logs --}}
    <fieldset class="form-part">
        <legend>2. Select Screening Results &amp; Daily Routine Logs</legend>
        <p class="muted" style="margin: 0 0 10px;">
            Pick at least one M-CHAT-R screening result or daily routine log. Risk tier (<strong>Low / Moderate / High</strong>) and Next-Step pathway are calculated and saved automatically.
        </p>

        @error('selection')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror

        <h3 style="margin-top: 14px;">M-CHAT-R Screening Results (Module 2)</h3>
        @if($screenings->isEmpty())
            <p class="muted">No screening results available yet.</p>
        @else
            <div class="choice-list">
                @foreach($screenings as $screening)
                    @php $sRiskClass = strtolower($screening->risk_level); @endphp
                    <label class="choice-row" for="screening-{{ $screening->id }}">
                        <input
                            type="checkbox"
                            id="screening-{{ $screening->id }}"
                            name="screening_ids[]"
                            value="{{ $screening->id }}"
                            @checked(in_array($screening->id, $selectedScreenings, true))>
                        <span class="choice-main">
                            <span class="choice-head">
                                <strong>{{ $screening->screening_date->format('d M Y') }} · Score {{ $screening->score }}/20</strong>
                                <span class="signal {{ $sRiskClass }}" style="font-size: 0.8rem;">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $screening->risk_level }}
                                </span>
                            </span>
                            <span class="muted" style="display: block; margin-top: 3px;">
                                Confidence: {{ $screening->confidence_level }} · {{ $screening->summary }}
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif

        <h3 style="margin-top: 22px;">Daily Routine Completion Logs (Module 3)</h3>
        @if($routines->isEmpty())
            <p class="muted">No daily routine logs available yet.</p>
        @else
            <div class="choice-list">
                @foreach($routines as $routine)
                    @php $rStatusClass = strtolower($routine->status); @endphp
                    <label class="choice-row" for="routine-{{ $routine->id }}">
                        <input
                            type="checkbox"
                            id="routine-{{ $routine->id }}"
                            name="routine_ids[]"
                            value="{{ $routine->id }}"
                            @checked(in_array($routine->id, $selectedRoutines, true))>
                        <span class="choice-main">
                            <span class="choice-head">
                                <strong>{{ $routine->title }}</strong>
                                <span class="signal {{ $rStatusClass }}" style="font-size: 0.8rem;">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $routine->status }}
                                </span>
                            </span>
                            <span class="muted" style="display: block; margin-top: 2px;">
                                {{ $routine->category }} · {{ $routine->scheduled_time }} ({{ $routine->log_date->format('Y-m-d') }})
                                @if($routine->notes) — {{ $routine->notes }} @endif
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
    </fieldset>

    {{-- Step 3: Child Situation Explanation --}}
    <fieldset class="form-part">
        <legend>3. Explain Child's Situation (Included in Report)</legend>

        <div class="field" style="margin-block-end: 0;">
            <label for="child_situation_notes">Child Situation Notes <span aria-hidden="true">*</span></label>
            <textarea
                id="child_situation_notes"
                name="child_situation_notes"
                required
                minlength="10"
                maxlength="3000"
                aria-describedby="situation-hint @error('child_situation_notes') situation-error @enderror"
                @error('child_situation_notes') aria-invalid="true" @enderror>{{ old('child_situation_notes', $isEdit ? $report->child_situation_notes : '') }}</textarea>
            <span id="situation-hint" class="field-hint">
                Explain everyday behaviours, communication moments, sensory triggers, or questions to include in the report (minimum 10 characters).
            </span>
            @error('child_situation_notes')
                <span id="situation-error" class="field-error">{{ $message }}</span>
            @enderror
        </div>
    </fieldset>

    {{-- Step 4 (Edit Only): Reviewer / NGO Professional Update & Status --}}
    @if($isEdit)
        <fieldset class="form-part">
            <legend>4. Reviewer / Professional Update (Optional)</legend>
            <p class="muted" style="margin: 0 0 14px;">
                Used by parents updating status or by an NGO/Clinic reviewer adding recommendation notes or escalating pathway risk.
            </p>

            <div class="field">
                <label for="reviewer_notes">Professional / Reviewer Recommendation Notes</label>
                <textarea
                    id="reviewer_notes"
                    name="reviewer_notes"
                    style="min-height: 92px;"
                    maxlength="2000">{{ old('reviewer_notes', $report->reviewer_notes) }}</textarea>
            </div>

            <div class="form-grid">
                <div class="field" style="margin-block-end: 0;">
                    <label for="status">Report Status <span aria-hidden="true">*</span></label>
                    <select id="status" name="status" required>
                        @foreach(\App\Models\Report::STATUSES as $statusOption)
                            <option value="{{ $statusOption }}" @selected($currentStatus === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field" style="margin-block-end: 0;">
                    <label for="risk_level">Risk Pathway Override (Reviewer / Escalation)</label>
                    <select id="risk_level" name="risk_level">
                        <option value="auto" @selected($currentRiskOption === 'auto')>Auto-calculate from selected screening(s)</option>
                        @foreach(\App\Models\Report::RISK_LEVELS as $level)
                            <option value="{{ $level }}" @selected($currentRiskOption === $level)>
                                {{ $level }} Risk — {{ \App\Models\Report::nextStepActionForRisk($level) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </fieldset>
    @endif

    <div class="sheet-band sheet-band-subtle actions-row" style="justify-content: flex-end;">
        <a href="{{ $isEdit ? route('reporting.show', $report) : route('reporting.index') }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $isEdit ? 'Save Changes & Notify Parent' : 'Generate Report' }}
        </button>
    </div>
</form>
