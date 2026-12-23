<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailDraft extends Model
{
    protected $fillable = [
        'user_id',
        'recipient',
        'subject',
        'email_style',
        'body',
        'greeting',
        'action_label',
        'action_url',
        'action_buttons',
        'attachments',
    ];

    protected $casts = [
        'attachments' => 'array',
        'action_buttons' => 'array',
    ];
}
