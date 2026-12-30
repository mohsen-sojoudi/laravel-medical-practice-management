<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicalNote extends Model
{
    protected $fillable = [
        'clinical_encounter_id',
        'chief_complaint',
        'history_of_present_illness',
        'medical_history',
        'surgical_history',
        'family_history',
        'social_history',
        'current_medications',
        'allergies',
        'physical_examination',
        'assessment',
        'treatment_plan',
        'follow_up_instructions',
    ];

    public function encounter()
    {
        return $this->belongsTo(ClinicalEncounter::class, 'clinical_encounter_id');
    }
}
