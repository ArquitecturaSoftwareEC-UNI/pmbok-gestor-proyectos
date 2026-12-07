<?php

namespace App\Http\Requests\Planning;

use App\Enums\RiskLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRiskRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', 'string', 'max:60'],
            'probability' => ['required', Rule::enum(RiskLevel::class)],
            'impact' => ['required', Rule::enum(RiskLevel::class)],
            'response_strategy' => ['required', 'string', 'max:40'],
            'mitigation_plan' => ['required', 'string', 'max:1000'],
            'owner' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del riesgo es obligatorio.',
            'title.required' => 'El título del riesgo es obligatorio.',
            'category.required' => 'La categoría del riesgo es obligatoria.',
            'probability.required' => 'Selecciona la probabilidad del riesgo.',
            'impact.required' => 'Selecciona el impacto del riesgo.',
            'response_strategy.required' => 'Selecciona una estrategia de respuesta.',
            'mitigation_plan.required' => 'El plan de mitigación o respuesta es obligatorio.',
            'owner.required' => 'El responsable del riesgo es obligatorio.',
        ];
    }
}
