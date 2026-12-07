<?php

namespace App\Http\Requests\Monitoring;

use App\Enums\ChangeImpactArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChangeRequestRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1500'],
            'impact_area' => ['required', Rule::enum(ChangeImpactArea::class)],
            'cost_delta' => ['required', 'numeric'],
            'schedule_delta_days' => ['required', 'integer'],
            'justification' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código de solicitud es obligatorio.',
            'title.required' => 'El título de la solicitud de cambio es obligatorio.',
            'description.required' => 'La descripción del cambio es obligatoria.',
            'impact_area.required' => 'Selecciona el área de impacto.',
            'justification.required' => 'La justificación del cambio es obligatoria.',
        ];
    }
}
