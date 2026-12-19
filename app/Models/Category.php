<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'description', 'default_loan_days', 'requires_approval'];

    protected function casts(): array
    {
        return ['requires_approval' => 'boolean', 'default_loan_days' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
