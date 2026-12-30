<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PracticeSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
