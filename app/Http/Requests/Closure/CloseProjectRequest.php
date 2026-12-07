<?php

namespace App\Http\Requests\Closure;

use Illuminate\Foundation\Http\FormRequest;

class CloseProjectRequest extends FormRequest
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
            'sponsor_acceptance_name' => ['required', 'string', 'max:120'],
            'closure_notes' => ['required', 'string', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sponsor_acceptance_name.required' => 'El nombre del Sponsor o aceptante es obligatorio.',
            'closure_notes.required' => 'Las notas finales de cierre son obligatorias.',
        ];
    }
}
