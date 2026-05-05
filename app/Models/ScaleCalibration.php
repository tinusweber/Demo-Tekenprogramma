<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScaleCalibration extends Model
{
    use HasFactory;

    protected $fillable = [
        'drawing_id',
        'start_x',
        'start_y',
        'end_x',
        'end_y',
        'pixel_distance',
        'real_distance_cm',
        'pixels_per_cm',
        'calibrated_at',
    ];

    protected function casts(): array
    {
        return [
            'start_x' => 'float',
            'start_y' => 'float',
            'end_x' => 'float',
            'end_y' => 'float',
            'pixel_distance' => 'float',
            'real_distance_cm' => 'float',
            'pixels_per_cm' => 'float',
            'calibrated_at' => 'datetime',
        ];
    }

    public function drawing(): BelongsTo
    {
        return $this->belongsTo(Drawing::class);
    }
}
