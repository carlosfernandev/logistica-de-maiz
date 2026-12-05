<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePedidoEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::in(['Pagado', 'Procesando', 'Enviado', 'Cancelado'])],
            'cantidad_recibida' => ['required_if:estado,Enviado', 'nullable', 'gt:0', ...ValidationRules::decimal(10)],
        ];
    }
}
