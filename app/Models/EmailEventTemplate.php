<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailEventTemplate extends Model
{
    protected $fillable = [
        'scope',
        'category',
        'name',
        'subject',
        'body',
        'user_id',
    ];
}
