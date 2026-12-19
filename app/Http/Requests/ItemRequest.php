<?php

namespace App\Http\Requests;

use App\Enums\TrackingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('item')?->id;

        return [
            'category_id' => ['required', Rule::exists('categories', 'id')->withoutTrashed()],
            'tracking' => ['required', Rule::enum(TrackingType::class)],
            'asset_tag' => ['required', 'string', 'max:50', Rule::unique('items')->ignore($id)],
            'serial_number' => ['nullable', 'string', 'max:100', Rule::unique('items')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'quantity_total' => ['required', 'integer', 'min:0', 'max:100000'],
            'accessories' => ['nullable', 'string', 'max:500'],
            'condition_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Accessories are typed as a comma-separated list. */
    public function data(): array
    {
        $data = $this->validated();
        $data['accessories'] = collect(explode(',', $data['accessories'] ?? ''))
            ->map(fn ($a) => trim($a))->filter()->unique()->values()->all();

        return $data;
    }
}
