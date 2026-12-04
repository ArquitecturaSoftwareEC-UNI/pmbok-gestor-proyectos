<?php

namespace App\Http\Requests\Initiation;

use App\Enums\DevelopmentApproach;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCharterRequest extends FormRequest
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
            'justification' => ['required', 'string', 'max:2000'],
            'objectives' => ['required', 'string', 'max:2000'],
            'high_level_scope' => ['required', 'string', 'max:2000'],
            'milestones_summary' => ['nullable', 'string', 'max:1500'],
            'assumptions' => ['nullable', 'string', 'max:1500'],
            'constraints' => ['nullable', 'string', 'max:1500'],
            'approved_budget' => ['required', 'numeric', 'min:0'],
            'development_approach' => ['required', Rule::enum(DevelopmentApproach::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'justification.required' => 'La justificación del proyecto es obligatoria.',
            'objectives.required' => 'Los objetivos medibles son obligatorios.',
            'high_level_scope.required' => 'El alcance de alto nivel es obligatorio.',
            'approved_budget.required' => 'El presupuesto aprobado es obligatorio.',
            'approved_budget.numeric' => 'El presupuesto aprobado debe ser numérico.',
            'development_approach.required' => 'Selecciona un enfoque de desarrollo PMBOK 7.',
        ];
    }
}
