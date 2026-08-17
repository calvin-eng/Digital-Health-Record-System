<?php

namespace App\Models;

use App\Traits\HasFormattedName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Child extends Model
{
    use HasFactory, HasFormattedName, SoftDeletes;

    protected $fillable = [
        'patient_id', 'name', 'dob', 'gender', 'birth_weight_kg', 'notes',
    ];

    protected function casts(): array
    {
        return ['dob' => 'date'];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function vaccinations()
    {
        return $this->hasMany(Vaccination::class);
    }

    public function age(): int
    {
        return $this->dob->diffInYears(now());
    }

    public function ageInMonths(): int
    {
        return $this->dob->diffInMonths(now());
    }

    public function getAgeInMonthsAttribute(): int
    {
        return $this->dob->diffInMonths(now());
    }

    public function childGrowthRecords()
    {
        return $this->hasMany(ChildGrowthRecord::class);
    }

    public function childVitaminRecords()
    {
        return $this->hasMany(ChildVitaminRecord::class);
    }

    public function childDewormingRecords()
    {
        return $this->hasMany(ChildDewormingRecord::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'child_badges')
            ->withPivot('awarded_at', 'seen_at')
            ->withTimestamps();
    }
}
