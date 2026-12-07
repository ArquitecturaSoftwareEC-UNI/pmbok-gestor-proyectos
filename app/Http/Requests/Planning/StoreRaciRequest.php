<?php

namespace App\Http\Requests\Planning;

use App\Enums\RaciRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRaciRequest extends FormRequest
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
            'activity' => ['required', 'string', 'max:150'],
            'role_name' => ['required', 'string', 'max:120'],
            'raci' => ['required', Rule::enum(RaciRole::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity.required' => 'La actividad o entregable es obligatoria.',
            'role_name.required' => 'El rol o integrante es obligatorio.',
            'raci.required' => 'Selecciona un rol RACI (R, A, C o I).',
        ];
    }
}
