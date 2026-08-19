<?php

namespace App\Observers;

use App\Models\Child;

class ChildObserver
{
    public function created(Child $child): void
    {
        $patient = $child->patient;

        if (! $patient || $patient->patient_category === 'postnatal') {
            return;
        }

        // Only the first child moves a patient from antenatal to postnatal;
        // subsequent children do not re-fire the transition.
        if ($patient->children()->count() === 1) {
            $patient->update(['patient_category' => 'postnatal']);
        }
    }
}
