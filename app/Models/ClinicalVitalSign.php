<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicalVitalSign extends Model
{
    protected $fillable = [
        'clinical_encounter_id',
        'temperature',
        'heart_rate',
        'respiratory_rate',
        'systolic_bp',
        'diastolic_bp',
        'oxygen_saturation',
        'height_cm',
        'weight_kg',
        'bmi',
        'notes',
        'recorded_by',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    public function encounter()
    {
        return $this->belongsTo(ClinicalEncounter::class, 'clinical_encounter_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
