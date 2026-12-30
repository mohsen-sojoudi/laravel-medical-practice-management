<?php

namespace App\Policies;

use App\Models\ClinicalEncounter;
use App\Models\User;

class ClinicalEncounterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin')
            || (
                $user->hasRole('doctor')
                && $user->doctor?->status === 'active'
            );
    }

    public function view(User $user, ClinicalEncounter $encounter): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('doctor')
            && $user->doctor?->status === 'active'
            && $user->doctor->id === $encounter->doctor_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin')
            || (
                $user->hasRole('doctor')
                && $user->doctor?->status === 'active'
            );
    }

    public function update(User $user, ClinicalEncounter $encounter): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('doctor')
            && $user->doctor?->status === 'active'
            && $user->doctor->id === $encounter->doctor_id;
    }
}
