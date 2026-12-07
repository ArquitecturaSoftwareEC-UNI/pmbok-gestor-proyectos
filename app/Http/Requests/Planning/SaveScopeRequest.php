<?php

namespace App\Http\Requests\Planning;

use App\Enums\DevelopmentApproach;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveScopeRequest extends FormRequest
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
            'development_approach' => ['required', Rule::enum(DevelopmentApproach::class)],
            'tailoring_notes' => ['nullable', 'string', 'max:1500'],
            'scope_statement' => ['required', 'string', 'max:3000'],
            'wbs_items' => ['required', 'array', 'min:1'],
            'wbs_items.*.code' => ['required', 'string', 'max:30'],
            'wbs_items.*.title' => ['required', 'string', 'max:150'],
            'wbs_items.*.deliverable' => ['nullable', 'string', 'max:250'],
            'wbs_items.*.acceptance_criteria' => ['nullable', 'string', 'max:250'],
            'wbs_items.*.estimated_hours' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'development_approach.required' => 'Selecciona un enfoque de desarrollo PMBOK 7.',
            'scope_statement.required' => 'El enunciado del alcance es obligatorio.',
            'wbs_items.required' => 'Agrega al menos un ítem de EDT o Backlog.',
            'wbs_items.min' => 'Agrega al menos un ítem de EDT o Backlog.',
            'wbs_items.*.code.required' => 'Cada ítem de EDT debe tener un código.',
            'wbs_items.*.title.required' => 'Cada ítem de EDT debe tener un título.',
        ];
    }
}
