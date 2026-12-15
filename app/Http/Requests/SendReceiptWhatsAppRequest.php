<?php

namespace App\Http\Requests;

use App\Domain\Documents\WhatsAppPhone;
use App\Models\CommercialTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SendReceiptWhatsAppRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $input = $this->input('phone');
        if (is_string($input) && strlen($input) <= 60) {
            $this->merge(['phone' => WhatsAppPhone::normalize($input) ?? $input]);
        }
    }

    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return Gate::allows('access-sales') && $transaction instanceof CommercialTransaction && $transaction->canSendReceiptViaWhatsApp();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'phone' => ['bail', 'required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.required' => 'Ingresa el teléfono del destinatario.',
            'phone.regex' => 'Ingresa un teléfono internacional con el prefijo del país o un móvil peruano de 9 dígitos.',
            'consent.accepted' => 'Confirma que el cliente autorizó el envío a este número.',
        ];
    }
}
