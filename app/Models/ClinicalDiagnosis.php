<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicalDiagnosis extends Model
{
    protected $fillable = [
        'clinical_encounter_id',
        'code',
        'code_system',
        'description',
        'diagnosis_type',
        'is_confirmed',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return ['is_confirmed' => 'boolean'];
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
