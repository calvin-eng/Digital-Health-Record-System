<?php

namespace App\Observers;

use App\Models\Vaccination;
use App\Services\BadgeEvaluationService;

class VaccinationObserver
{
    public function created(Vaccination $vaccination): void
    {
        if ($vaccination->child) {
            app(BadgeEvaluationService::class)->evaluateForChild($vaccination->child);
        }
    }
}
