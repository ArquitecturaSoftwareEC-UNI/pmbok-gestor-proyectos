<?php

namespace App\Http\Requests\Monitoring;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvmMeasurementRequest extends FormRequest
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
            'measurement_date' => ['required', 'date'],
            'bac' => ['required', 'numeric', 'gt:0'],
            'pv' => ['required', 'numeric', 'min:0'],
            'ev' => ['required', 'numeric', 'min:0'],
            'ac' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'measurement_date.required' => 'La fecha de corte EVM es obligatoria.',
            'bac.gt' => 'El presupuesto total (BAC) debe ser mayor a 0.',
            'pv.min' => 'El valor planificado (PV) no puede ser negativo.',
            'ev.min' => 'El valor ganado (EV) no puede ser negativo.',
            'ac.min' => 'El costo real (AC) no puede ser negativo.',
        ];
    }
}
