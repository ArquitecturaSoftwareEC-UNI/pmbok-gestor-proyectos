<?php

namespace App\Http\Requests\Execution;

use Illuminate\Foundation\Http\FormRequest;

class StoreExecutionDeliverableRequest extends FormRequest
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
            'wbs_code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'acceptance_criteria' => ['required', 'string', 'max:1000'],
            'responsible_name' => ['required', 'string', 'max:120'],
            'planned_value' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'wbs_code.required' => 'El código EDT es obligatorio.',
            'title.required' => 'El título del entregable es obligatorio.',
            'acceptance_criteria.required' => 'Los criterios de aceptación son obligatorios.',
            'responsible_name.required' => 'El responsable del entregable es obligatorio.',
            'planned_value.required' => 'El valor planificado es obligatorio.',
        ];
    }
}
