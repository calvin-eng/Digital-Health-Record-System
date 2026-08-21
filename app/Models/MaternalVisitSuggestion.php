<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MaternalVisitSuggestion extends Model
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
        'patient_id', 'suggested_by', 'visit_type', 'suggested_date',
        'reason', 'next_visit_interval', 'visit_sequence', 'source_appointment_id', 'status', 'reviewed_by', 'resulting_appointment_id',
    ];

    protected function casts(): array
    {
        return ['suggested_date' => 'date'];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function suggestedBy()
    {
        return $this->belongsTo(User::class, 'suggested_by');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function resultingAppointment()
    {
        return $this->belongsTo(Appointment::class, 'resulting_appointment_id');
    }

    public function sourceAppointment()
    {
        return $this->belongsTo(Appointment::class, 'source_appointment_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function nextVisitIntervalLabel(): ?string
    {
        if (! $this->next_visit_interval) {
            return null;
        }

        [$unit, $value] = array_pad(explode(':', $this->next_visit_interval, 2), 2, null);

        return $unit && $value ? $value.' '.__($unit === 'week' ? 'weeks' : 'days') : $this->next_visit_interval;
    }
}
