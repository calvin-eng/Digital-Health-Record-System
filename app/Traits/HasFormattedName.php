<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HasFormattedName
{
    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = $this->formatName($value);
    }

    public function setNextOfKinAttribute($value): void
    {
        $this->attributes['next_of_kin'] = $this->formatName($value);
    }

    private function formatName($value): ?string
    {
        return $value === null ? null : Str::title($value);
    }
}
