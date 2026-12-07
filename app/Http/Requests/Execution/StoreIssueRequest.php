<?php

namespace App\Http\Requests\Execution;

use App\Enums\RiskLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIssueRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:150'],
            'severity' => ['required', Rule::enum(RiskLevel::class)],
            'owner' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'El código del impedimento es obligatorio.',
            'title.required' => 'La descripción del impedimento es obligatoria.',
            'severity.required' => 'Selecciona la severidad del impedimento.',
            'owner.required' => 'El responsable de resolución es obligatorio.',
        ];
    }
}
