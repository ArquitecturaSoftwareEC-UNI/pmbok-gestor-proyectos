<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class AdvancePhaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $project = $this->route('proyecto');

        return $user instanceof User
            && $project instanceof Project
            && $user->can('managePhase', $project);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Ingresa un comentario de aprobación para registrar el paso de fase.',
            'comment.min' => 'El comentario de aprobación debe tener al menos 5 caracteres.',
        ];
    }
}
