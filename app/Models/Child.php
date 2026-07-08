<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Child extends Model
{
    use HasFactory, SoftDeletes;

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
}