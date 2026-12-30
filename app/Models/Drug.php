<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Drug extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'generic_name',
        'brand_name',
        'strength',
        'dosage_form',
        'route',
        'manufacturer',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Drug $drug) {
            $drug->uuid ??= (string) Str::uuid();
        });
    }
}
