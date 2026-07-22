<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MaternalRecord extends Model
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
        'patient_id', 'rch_user_id', 'visit_date', 'gestation_weeks',
        'weight_kg', 'blood_pressure', 'hemoglobin',
        'diagnosis', 'treatment', 'notes', 'visit_type',
    ];

    protected function casts(): array
    {
        return ['visit_date' => 'date'];
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function rchUser()
    {
        return $this->belongsTo(User::class, 'rch_user_id');
    }
}