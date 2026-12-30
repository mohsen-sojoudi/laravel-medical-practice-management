<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Doctor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'professional_title',
        'medical_license_number',
        'bio',
        'signature_path',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(
            Specialty::class,
            'doctor_specialties'
        )->withPivot('is_primary')
            ->withTimestamps();
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(
            Service::class,
            'doctor_services'
        )->withPivot([
            'price',
            'duration',
            'is_active',
        ])->withTimestamps();
    }

    public function servicePriceHistories(): HasMany
    {
        return $this->hasMany(ServicePriceHistory::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Doctor $doctor) {
            if (empty($doctor->uuid)) {
                $doctor->uuid = (string) Str::uuid();
            }
        });
    }
}
