<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Appointment extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'patient_id', 'rch_user_id', 'created_by',
        'scheduled_at', 'rescheduled_from', 'status', 'type', 'visit_sequence', 'notes', 'notes_en', 'notes_sw', 'sent_reminders',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'rescheduled_from' => 'datetime',
            'sent_reminders' => 'array',
        ];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function rchUser()
    {
        return $this->belongsTo(User::class, 'rch_user_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function changeRequests()
    {
        return $this->hasMany(AppointmentChangeRequest::class);
    }

    public function latestChangeRequest()
    {
        return $this->hasOne(AppointmentChangeRequest::class)->latestOfMany();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isArrived(): bool
    {
        return $this->status === 'arrived';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
}
