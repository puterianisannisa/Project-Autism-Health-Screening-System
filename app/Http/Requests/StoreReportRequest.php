<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'report_date' => ['required', 'date'],
            'screening_ids' => ['nullable', 'array'],
            'screening_ids.*' => ['integer', 'exists:report_screenings,id'],
            'routine_ids' => ['nullable', 'array'],
            'routine_ids.*' => ['integer', 'exists:report_routines,id'],
            'risk_level' => ['nullable', 'string', Rule::in(['auto', ...Report::RISK_LEVELS])],
            'confidence_level' => ['nullable', 'string', Rule::in(Report::CONFIDENCE_LEVELS)],
            'status' => ['required', 'string', Rule::in(Report::STATUSES)],
            'child_situation_notes' => ['required', 'string', 'min:10', 'max:3000'],
            'reviewer_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Enter a descriptive title for this report.',
            'child_situation_notes.required' => 'Please explain the child\'s current situation to include inside the report.',
            'child_situation_notes.min' => 'Please write at least 10 characters explaining the child\'s situation.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $screenings = $this->input('screening_ids', []);
                $routines = $this->input('routine_ids', []);

                if (empty($screenings) && empty($routines)) {
                    $validator->errors()->add(
                        'selection',
                        'Select at least one M-CHAT-R screening result or daily routine log to include in the report.'
                    );
                }
            },
        ];
    }
}
