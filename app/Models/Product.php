<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'icon',
        'default_width_cm',
        'default_height_cm',
        'unit_price',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_width_cm' => 'float',
            'default_height_cm' => 'float',
            'unit_price' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function placedProducts(): HasMany
    {
        return $this->hasMany(PlacedProduct::class);
    }
}
