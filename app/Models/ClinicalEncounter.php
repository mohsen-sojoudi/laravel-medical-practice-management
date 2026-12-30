<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ClinicalEncounter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'appointment_id',
        'started_at',
        'completed_at',
        'status',
        'summary',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ClinicalEncounter $encounter) {
            $encounter->uuid ??= (string) Str::uuid();
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function note()
    {
        return $this->hasOne(ClinicalNote::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(ClinicalVitalSign::class);
    }

    public function diagnoses()
    {
        return $this->hasMany(ClinicalDiagnosis::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
