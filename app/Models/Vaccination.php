<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Vaccination extends Model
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
        'child_id', 'rch_user_id', 'vaccine_name', 'dose_number',
        'scheduled_age_weeks', 'scheduled_age_months',
        'date_given', 'next_due', 'batch_number', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_given'          => 'date',
            'next_due'            => 'date',
            'dose_number'         => 'integer',
            'scheduled_age_weeks'  => 'integer',
            'scheduled_age_months' => 'integer',
        ];
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function rchUser()
    {
        return $this->belongsTo(User::class, 'rch_user_id');
    }

    public function isDue(): bool
    {
        return $this->next_due && $this->next_due->isPast();
    }
}