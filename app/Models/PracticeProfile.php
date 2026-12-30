<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PracticeProfile extends Model
{
    protected $fillable = [
        'name',
        'legal_name',
        'phone',
        'email',
        'website',
        'address',
        'city',
        'postal_code',
        'country_code',
        'logo_path',
        'timezone',
        'default_locale',
        'currency',
    ];
}
