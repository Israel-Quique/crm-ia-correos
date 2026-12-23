<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailMessage extends Model
{
    protected $fillable = [
        'direction',
        'sender',
        'recipient',
        'subject',
        'body',
        'body_format',
        'attachments',
        'status',
        'error_message',
        'sent_at',
        'received_at',
    ];

    protected $casts = [
        'attachments' => 'array',
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
    ];
}
