<?php

namespace App\Models;

use App\Traits\HasFormattedName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Patient extends Model
{
    use HasFactory, HasFormattedName, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'user_id', 'reg_number', 'name', 'dob', 'gender',
        'phone', 'address', 'next_of_kin', 'next_of_kin_phone', 'medical_notes',
        'patient_category',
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

    // --- System access ---
    public function getHasSystemAccessAttribute(): bool
    {
        return (bool) $this->user_id;
    }

    public function scopeWithAccess($query)
    {
        return $query->whereNotNull('user_id');
    }

    public function scopeWithoutAccess($query)
    {
        return $query->whereNull('user_id');
    }

    // --- Helpers ---
    public function age(): int
    {
        return $this->dob->diffInYears(now());
    }
}
