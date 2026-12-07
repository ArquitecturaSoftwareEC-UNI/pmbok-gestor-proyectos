<?php

namespace App\Http\Requests\Closure;

use App\Enums\LessonType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonRequest extends FormRequest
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
            'category' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::enum(LessonType::class)],
            'situation' => ['required', 'string', 'max:1000'],
            'impact' => ['required', 'string', 'max:1000'],
            'recommendation' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'La categoría de la lección aprendida es obligatoria.',
            'type.required' => 'Selecciona el tipo de lección aprendida.',
            'situation.required' => 'Describe la situación observada.',
            'impact.required' => 'Describe el impacto en el proyecto.',
            'recommendation.required' => 'La recomendación para futuros proyectos es obligatoria.',
        ];
    }
}
