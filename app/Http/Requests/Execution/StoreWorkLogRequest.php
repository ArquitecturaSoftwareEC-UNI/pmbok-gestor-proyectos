<?php

namespace App\Http\Requests\Execution;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'deliverable_id' => ['nullable', 'string', 'max:64'],
            'team_member' => ['required', 'string', 'max:120'],
            'work_date' => ['required', 'date'],
            'hours_worked' => ['required', 'numeric', 'gt:0'],
            'actual_cost' => ['required', 'numeric', 'min:0'],
            'progress_summary' => ['required', 'string', 'max:1000'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'team_member.required' => 'El integrante del equipo es obligatorio.',
            'work_date.required' => 'La fecha de trabajo es obligatoria.',
            'hours_worked.gt' => 'Las horas trabajadas deben ser mayores a 0.',
            'actual_cost.min' => 'El costo real no puede ser negativo.',
            'progress_summary.required' => 'El resumen de avance es obligatorio.',
        ];
    }
}
