<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', Project::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('mongodb.projects', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'sponsor' => ['required', 'string', 'max:120'],
            'manager_id' => ['required', 'string', Rule::exists('mongodb.users', '_id')],
            'preliminary_budget' => ['required', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del proyecto es obligatorio.',
            'code.unique' => 'Ya existe un proyecto con ese código.',
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'description.required' => 'La descripción es obligatoria.',
            'sponsor.required' => 'El sponsor es obligatorio.',
            'manager_id.required' => 'Selecciona un gerente responsable.',
            'manager_id.exists' => 'El gerente seleccionado no existe.',
            'preliminary_budget.required' => 'Ingresa el presupuesto preliminar.',
            'preliminary_budget.numeric' => 'El presupuesto debe ser un número válido.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ];
    }
}
