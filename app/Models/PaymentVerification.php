<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentVerification extends Model
{
    protected $table = 'whatsapp_payment_verifications';

    protected $fillable = [
        'whatsapp_message_id',
        'status',
        'reviewed_by',
        'reviewed_at',
        'customer_request_status',
        'customer_request_code',
        'customer_request_price',
        'customer_request_error',
        'customer_request_attempted_at',
        'customer_package_data',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'customer_request_price' => 'decimal:2',
            'customer_request_attempted_at' => 'datetime',
            'customer_package_data' => 'array',
        ];
    }

    public function message()
    {
        return $this->belongsTo(WhatsAppMessage::class, 'whatsapp_message_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
