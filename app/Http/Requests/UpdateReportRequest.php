<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Validation\Rule;

class UpdateReportRequest extends StoreReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'risk_level' => ['nullable', 'string', Rule::in(['auto', ...Report::RISK_LEVELS])],
            'confidence_level' => ['nullable', 'string', Rule::in(Report::CONFIDENCE_LEVELS)],
            'status' => ['required', 'string', Rule::in(Report::STATUSES)],
            'reviewer_notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
