<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    protected $fillable = ['to_phone', 'message', 'status', 'provider', 'response'];
}
