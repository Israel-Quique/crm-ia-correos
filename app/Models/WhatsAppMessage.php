<?php

namespace App\Models;
use App\Models\User;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';
    protected $fillable = ['provider_message_id', 'phone', 'contact_name', 'direction', 'message_type', 'message', 'status', 'raw_payload', 'received_at', 'auto_reply_status', 'read_at', 'source', 'source_id', 'sender_user_id', 'language_code'];
    protected $casts = ['raw_payload' => 'array', 'received_at' => 'datetime', 'read_at' => 'datetime'];
    public function sender() { return $this->belongsTo(User::class, 'sender_user_id'); }
    public function paymentVerification() { return $this->hasOne(PaymentVerification::class, 'whatsapp_message_id'); }

    public function scopePaymentProofCandidate(Builder $query): Builder
    {
        return $query
            ->where('direction', 'inbound')
            ->whereIn('message_type', ['image', 'document'])
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('whatsapp_messages as payment_qr_messages')
                    ->whereColumn('payment_qr_messages.phone', 'whatsapp_messages.phone')
                    ->where('payment_qr_messages.direction', 'outbound')
                    ->where('payment_qr_messages.source', 'payment_qr')
                    ->whereColumn('payment_qr_messages.received_at', '<=', 'whatsapp_messages.received_at');
            });
    }
}
