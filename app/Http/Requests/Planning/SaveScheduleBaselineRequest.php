<?php

namespace App\Http\Requests\Planning;

use Illuminate\Foundation\Http\FormRequest;

class SaveScheduleBaselineRequest extends FormRequest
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
            'planned_start_date' => ['required', 'date'],
            'planned_end_date' => ['required', 'date', 'after_or_equal:planned_start_date'],
            'cost_baseline' => ['required', 'numeric', 'gt:0'],
            'schedule_milestones' => ['required', 'array', 'min:1'],
            'schedule_milestones.*.name' => ['required', 'string', 'max:150'],
            'schedule_milestones.*.due_date' => ['required', 'date'],
            'schedule_milestones.*.deliverable_code' => ['nullable', 'string', 'max:30'],
            'schedule_milestones.*.planned_value' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'planned_start_date.required' => 'La fecha de inicio planificada es obligatoria.',
            'planned_end_date.required' => 'La fecha de fin planificada es obligatoria.',
            'planned_end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'cost_baseline.required' => 'La línea base de presupuesto es obligatoria.',
            'cost_baseline.gt' => 'La línea base de presupuesto debe ser mayor a 0.',
            'schedule_milestones.required' => 'Registra al menos un hito del cronograma.',
            'schedule_milestones.min' => 'Registra al menos un hito del cronograma.',
            'schedule_milestones.*.name.required' => 'Cada hito debe tener un nombre.',
            'schedule_milestones.*.due_date.required' => 'Cada hito debe tener una fecha objetivo.',
        ];
    }
}
