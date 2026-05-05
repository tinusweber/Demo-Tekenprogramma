<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlacedProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'drawing_id',
        'product_id',
        'label',
        'x',
        'y',
        'width_cm',
        'height_cm',
        'rotation_degrees',
        'note',
        'sort_order',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'width_cm' => 'float',
            'height_cm' => 'float',
            'rotation_degrees' => 'float',
            'sort_order' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function drawing(): BelongsTo
    {
        return $this->belongsTo(Drawing::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
