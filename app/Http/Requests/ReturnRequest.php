<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['lines' => array_filter((array) $this->input('lines'), fn ($l) => ! empty($l['selected']))]);
    }

    public function rules(): array
    {
        return [
            'lines' => ['required', 'array'],
            'lines.*.condition' => ['required', 'string', 'max:1000'],
            'lines.*.checks' => ['nullable', 'array'],
            'lines.*.checks.*' => ['string'],
            'lines.*.damaged' => ['nullable', 'boolean'],
            'lines.*.lost' => ['nullable', 'boolean'],
            'lines.*.written_off' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'lines.required' => 'Select at least one item being returned.',
            'lines.*.condition.required' => 'Record the return condition of every selected item.',
        ];
    }
}
