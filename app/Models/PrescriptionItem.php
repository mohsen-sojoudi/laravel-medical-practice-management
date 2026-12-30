<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'prescription_id',
        'drug_id',
        'generic_name',
        'brand_name',
        'strength',
        'dosage_form',
        'dose',
        'dose_unit',
        'route',
        'frequency',
        'duration_value',
        'duration_unit',
        'quantity',
        'quantity_unit',
        'refills',
        'instructions',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_value' => 'decimal:2',
            'quantity' => 'decimal:2',
        ];
    }

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }
}
