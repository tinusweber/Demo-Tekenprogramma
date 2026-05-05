<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Drawing extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'original_filename',
        'storage_path',
        'mime_type',
        'width_px',
        'height_px',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'width_px' => 'integer',
            'height_px' => 'integer',
        ];
    }

    public function placedProducts(): HasMany
    {
        return $this->hasMany(PlacedProduct::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scaleCalibration(): HasOne
    {
        return $this->hasOne(ScaleCalibration::class);
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->storage_path);
    }
}
