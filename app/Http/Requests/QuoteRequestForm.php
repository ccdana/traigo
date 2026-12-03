<?php

namespace App\Http\Requests;

use App\Support\WebPhone;
use Illuminate\Foundation\Http\FormRequest;

/** «Pide tu cotización» de la página por mayor. */
class QuoteRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['bail', 'required', 'string', 'max:20', WebPhone::validateFor(
                $this->input('phone_country'), '/^\+?[\d\s\-()]{7,20}$/', 'Escribe un número de WhatsApp válido.',
            )],
            'message' => ['required', 'string', 'max:1000'],
            // Trampa para robots: una persona no ve este campo.
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'tu nombre o empresa', 'phone' => 'tu WhatsApp', 'message' => 'qué necesitas'];
    }

    public function isSpam(): bool
    {
        return filled($this->validated('website'));
    }
}
