<?php

namespace App\Http\Requests\Closure;

use Illuminate\Foundation\Http\FormRequest;

class SaveClosureRequest extends FormRequest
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
            'executive_summary' => ['required', 'string', 'max:3000'],
            'objectives_achievement' => ['required', 'string', 'max:2000'],
            'final_cost' => ['required', 'numeric', 'min:0'],
            'actual_end_date' => ['required', 'date'],
            'handover_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'executive_summary.required' => 'El resumen ejecutivo de cierre es obligatorio.',
            'objectives_achievement.required' => 'El detalle de cumplimiento de objetivos es obligatorio.',
            'final_cost.required' => 'El costo final real es obligatorio.',
            'actual_end_date.required' => 'La fecha real de finalización es obligatoria.',
        ];
    }
}
