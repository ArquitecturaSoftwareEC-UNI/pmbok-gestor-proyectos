<?php

namespace App\Http\Requests\Execution;

use Illuminate\Foundation\Http\FormRequest;

class AcceptDeliverableRequest extends FormRequest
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
            'client_accepted_by' => ['required', 'string', 'max:120'],
            'acceptance_notes' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_accepted_by.required' => 'Indica el nombre del cliente o representante que acepta.',
            'acceptance_notes.required' => 'Las notas de aceptación son obligatorias.',
        ];
    }
}
