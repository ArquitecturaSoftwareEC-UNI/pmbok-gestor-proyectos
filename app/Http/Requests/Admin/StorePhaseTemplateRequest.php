<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePhaseTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('manage', PhaseDeliverableTemplate::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('mongodb.phase_deliverable_templates', 'code')],
            'name' => ['required', 'string', 'max:160'],
            'phase' => ['required', 'string', Rule::in(ProjectPhase::values())],
            'pmbok_domains' => ['required', 'string', 'max:300'],
            'required' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del entregable es obligatorio.',
            'code.unique' => 'Ya existe una plantilla con ese código.',
            'name.required' => 'El nombre del entregable es obligatorio.',
            'phase.required' => 'Selecciona la fase PMBOK.',
            'phase.in' => 'La fase seleccionada no es válida.',
            'pmbok_domains.required' => 'Indica al menos un dominio de desempeño PMBOK 7.',
        ];
    }
}
