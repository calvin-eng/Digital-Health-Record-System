<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Badge extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'description', 'icon',
        'criteria_type', 'criteria_config', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'criteria_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function children()
    {
        return $this->belongsToMany(Child::class, 'child_badges')
            ->withPivot('awarded_at', 'seen_at')
            ->withTimestamps();
    }
}
