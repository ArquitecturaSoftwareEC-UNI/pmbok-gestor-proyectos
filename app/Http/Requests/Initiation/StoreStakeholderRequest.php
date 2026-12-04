<?php

namespace App\Http\Requests\Initiation;

use App\Enums\StakeholderLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStakeholderRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'role' => ['required', 'string', 'max:120'],
            'organization' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'power' => ['required', Rule::enum(StakeholderLevel::class)],
            'interest' => ['required', Rule::enum(StakeholderLevel::class)],
            'expectations' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del interesado es obligatorio.',
            'role.required' => 'El rol del interesado es obligatorio.',
            'organization.required' => 'La organización o área es obligatoria.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'power.required' => 'Selecciona el nivel de poder.',
            'interest.required' => 'Selecciona el nivel de interés.',
        ];
    }
}
