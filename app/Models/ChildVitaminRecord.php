<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildVitaminRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'child_id', 'given_date', 'month_milestone',
        'dose_number', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'given_date'     => 'date',
            'month_milestone' => 'integer',
            'dose_number'     => 'integer',
        ];
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
