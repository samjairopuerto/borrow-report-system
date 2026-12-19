<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /** Only the ticked lines are being handed over; ignore the rest of the form. */
    protected function prepareForValidation(): void
    {
        $this->merge(['lines' => array_filter((array) $this->input('lines'), fn ($l) => ! empty($l['selected']))]);
    }

    public function rules(): array
    {
        return [
            'identity_verified' => ['accepted'],
            'lines' => ['required', 'array'],
            'lines.*.condition' => ['required', 'string', 'max:1000'],
            'lines.*.checks' => ['nullable', 'array'],
            'lines.*.checks.*' => ['string'],
        ];
    }

    public function messages(): array
    {
        return [
            'identity_verified.accepted' => "Confirm that you verified the borrower's ID.",
            'lines.required' => 'Select at least one item to hand over.',
            'lines.*.condition.required' => 'Record the condition of every selected item.',
        ];
    }
}
