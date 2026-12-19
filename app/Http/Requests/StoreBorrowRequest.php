<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pickup_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:pickup_date'],
            'purpose' => ['required', 'string', 'min:5', 'max:1000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
