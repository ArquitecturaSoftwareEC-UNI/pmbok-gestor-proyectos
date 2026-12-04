<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $project = $this->route('proyecto');

        return $user instanceof User
            && $project instanceof Project
            && $user->can('update', $project);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $project = $this->route('proyecto');
        $ignoreId = $project instanceof Project ? $project->getKey() : null;

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('mongodb.projects', 'code')->ignore($ignoreId, '_id'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'sponsor' => ['required', 'string', 'max:120'],
            'manager_id' => ['required', 'string', Rule::exists('mongodb.users', '_id')],
            'status' => ['required', 'string', Rule::in(ProjectStatus::values())],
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
            'code.unique' => 'Ya existe otro proyecto con ese código.',
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'description.required' => 'La descripción es obligatoria.',
            'sponsor.required' => 'El sponsor es obligatorio.',
            'manager_id.required' => 'Selecciona un gerente responsable.',
            'status.in' => 'El estado seleccionado no es válido.',
            'preliminary_budget.required' => 'Ingresa el presupuesto preliminar.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ];
    }
}
