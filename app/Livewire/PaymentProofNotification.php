<?php

namespace App\Livewire;

use App\Models\WhatsAppMessage;
use Livewire\Component;

class PaymentProofNotification extends Component
{
    public function render()
    {
        abort_unless(auth()->user()?->hasPermission('ver-comprobantes'), 403);

        return view('livewire.payment-proof-notification', [
            'pendingCount' => WhatsAppMessage::query()
                ->paymentProofCandidate()
                ->whereDoesntHave('paymentVerification')
                ->count(),
        ]);
    }
}
