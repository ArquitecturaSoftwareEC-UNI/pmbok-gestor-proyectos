<?php

namespace App\Http\Requests\Initiation;

use Illuminate\Foundation\Http\FormRequest;

class ApproveCharterRequest extends FormRequest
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
            'sponsor_name' => ['required', 'string', 'max:150'],
            'approval_notes' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sponsor_name.required' => 'El nombre del sponsor que aprueba el acta es obligatorio.',
            'approval_notes.required' => 'Las notas de aprobación son obligatorias.',
        ];
    }
}
