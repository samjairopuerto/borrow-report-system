<?php

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\TrackingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    /** `status` is deliberately not fillable: only the services may move it. */
    protected $fillable = [
        'category_id', 'tracking', 'asset_tag', 'serial_number', 'name', 'brand_model',
        'accessories', 'condition_notes', 'quantity_total', 'location',
    ];

    protected $attributes = ['status' => 'available', 'tracking' => 'serialized', 'quantity_total' => 1];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'tracking' => TrackingType::class,
            'accessories' => 'array',
            'quantity_total' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function borrowItems(): HasMany
    {
        return $this->hasMany(BorrowItem::class);
    }

    public function isSerialized(): bool
    {
        return $this->tracking === TrackingType::Serialized;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        // Escape LIKE wildcards so "%" or "_" typed by a user are matched literally.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($term))).'%';

        return $query->where(function (Builder $q) use ($like) {
            foreach (['name', 'asset_tag', 'serial_number', 'brand_model'] as $column) {
                $q->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '!'", [$like]);
            }
            $q->orWhereHas('category', fn ($c) => $c->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$like]));
        });
    }
}
