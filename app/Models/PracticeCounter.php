<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PracticeCounter extends Model
{
    protected $fillable = [
        'key',
        'current_value',
        'prefix',
        'padding',
    ];

    protected $casts = [
        'current_value' => 'integer',
        'padding' => 'integer',
    ];
}
