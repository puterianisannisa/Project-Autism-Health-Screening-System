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

    $currentRiskOption = old('risk_level', 'auto');
    $currentStatus = old('status', $isEdit ? $report->status : 'Finalized');
@endphp

<form method="POST" action="{{ $formAction }}" class="sheet form-sheet" aria-labelledby="form-heading">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <fieldset class="form-part">
        <legend>1. Report Title</legend>
        <div class="field" style="margin-block-end: 0;">
            <label for="title">Title <span aria-hidden="true">*</span></label>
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

    <fieldset class="form-part">
        <legend>2. Select Records to Include</legend>
        <p class="muted" style="margin: 0 0 10px;">
            Choose at least one screening result or daily routine log. Risk level and next step are calculated automatically.
        </p>

        @error('selection')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror

        <h3 style="margin-top: 14px;">M-CHAT-R Screenings</h3>
        @if($screenings->isEmpty())
            <p class="muted">No screening results available.</p>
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
                                <strong>{{ $screening->screening_date->format('d M Y') }} · {{ $screening->score }}/20</strong>
                                <span class="signal {{ $sRiskClass }}" style="font-size: 0.8rem;">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $screening->risk_level }}
                                </span>
                            </span>
                            <span class="muted" style="display: block; margin-top: 3px;">{{ $screening->summary }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif

        <h3 style="margin-top: 20px;">Daily Routine Logs</h3>
        @if($routines->isEmpty())
            <p class="muted">No routine logs available.</p>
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
                                {{ $routine->category }} · {{ $routine->scheduled_time }}
                                @if($routine->notes) — {{ $routine->notes }} @endif
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
    </fieldset>

    <fieldset class="form-part">
        <legend>3. Child's Current Situation</legend>
        <div class="field" style="margin-block-end: 0;">
            <label for="child_situation_notes">Parent Notes <span aria-hidden="true">*</span></label>
            <textarea
                id="child_situation_notes"
                name="child_situation_notes"
                required
                minlength="10"
                maxlength="3000"
                aria-describedby="situation-hint @error('child_situation_notes') situation-error @enderror"
                @error('child_situation_notes') aria-invalid="true" @enderror>{{ old('child_situation_notes', $isEdit ? $report->child_situation_notes : '') }}</textarea>
            <span id="situation-hint" class="field-hint">
                Note your child's behaviour, concerns, or questions for the doctor (at least 10 characters).
            </span>
            @error('child_situation_notes')
                <span id="situation-error" class="field-error">{{ $message }}</span>
            @enderror
        </div>
    </fieldset>

    @if($isEdit)
        <fieldset class="form-part">
            <legend>4. Reviewer Notes &amp; Status (Optional)</legend>

            <div class="field">
                <label for="reviewer_notes">Reviewer Notes</label>
                <textarea
                    id="reviewer_notes"
                    name="reviewer_notes"
                    style="min-height: 90px;"
                    maxlength="2000">{{ old('reviewer_notes', $report->reviewer_notes) }}</textarea>
            </div>

            <div class="form-grid">
                <div class="field" style="margin-block-end: 0;">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        @foreach(\App\Models\Report::STATUSES as $statusOption)
                            <option value="{{ $statusOption }}" @selected($currentStatus === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field" style="margin-block-end: 0;">
                    <label for="risk_level">Risk Level</label>
                    <select id="risk_level" name="risk_level">
                        <option value="auto" @selected($currentRiskOption === 'auto')>Auto (from selected screenings)</option>
                        @foreach(\App\Models\Report::RISK_LEVELS as $level)
                            <option value="{{ $level }}" @selected($currentRiskOption === $level)>
                                {{ $level }} — {{ \App\Models\Report::nextStepActionForRisk($level) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </fieldset>
    @endif

    <div class="sheet-band sheet-band-subtle actions-row" style="justify-content: space-between;">
        <span class="muted" style="font-size: 0.82rem;">
            @if($isEdit) Saving notifies the parent. @endif
        </span>
        <div class="actions-row">
            <a href="{{ $isEdit ? route('reporting.show', $report) : route('reporting.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Save Changes' : 'Generate Report' }}
            </button>
        </div>
    </div>
</form>
