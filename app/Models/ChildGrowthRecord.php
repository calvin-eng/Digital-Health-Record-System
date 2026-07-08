<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildGrowthRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'child_id', 'visit_date', 'weight_kg', 'height_cm',
        'growth_status', 'return_date', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date'  => 'date',
            'return_date' => 'date',
            'weight_kg'   => 'decimal:2',
            'height_cm'   => 'decimal:2',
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
