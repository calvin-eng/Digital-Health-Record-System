<?php

namespace App\Models;

use App\Traits\HasFormattedName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Models\Concerns\CausesActivity;
use Spatie\Activitylog\Support\LogOptions;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, LogsActivity, CausesActivity, HasFormattedName;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'avatar', 'is_active'
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // --- Role helpers ---
    public function isAdmin():     bool { return $this->role === 'admin'; }
    public function isRch():       bool { return $this->role === 'rch'; }
    public function isSecretary(): bool { return $this->role === 'secretary'; }
    public function isParent():    bool { return $this->role === 'parent'; }

    // --- Relationships ---
    public function patient()
    {
        return $this->hasOne(Patient::class); // parent user linked to a patient record
    }

    public function maternalRecords()
    {
        return $this->hasMany(MaternalRecord::class, 'rch_user_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'rch_user_id');
    }

    public function bookedAppointments()
    {
        return $this->hasMany(Appointment::class, 'created_by');
    }
}