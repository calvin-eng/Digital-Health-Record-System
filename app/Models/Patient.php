<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'reg_number', 'name', 'dob', 'gender',
        'phone', 'address', 'next_of_kin', 'next_of_kin_phone', 'medical_notes',
    ];

    protected function casts(): array
    {
        return ['dob' => 'date'];
    }

    // --- Relationships ---
    public function user()
    {
        return $this->belongsTo(User::class); // linked parent account
    }

    public function children()
    {
        return $this->hasMany(Child::class);
    }

    public function maternalRecords()
    {
        return $this->hasMany(MaternalRecord::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    // --- Helpers ---
    public function age(): int
    {
        return $this->dob->diffInYears(now());
    }
}