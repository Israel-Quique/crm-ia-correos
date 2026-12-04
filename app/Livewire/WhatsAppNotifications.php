<?php

namespace App\Livewire;

use App\Models\WhatsAppMessage;
use App\Models\PostalClaim;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class WhatsAppNotifications extends Component
{
    #[Locked]
    public int $lastInboundMessageId = 0;

    public function mount(): void
    {
        $this->lastInboundMessageId = (int) WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->max('id');
    }

    public function checkForNewMessages(): void
    {
        $newMessages = WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->where('id', '>', $this->lastInboundMessageId)
            ->orderBy('id')
            ->get(['id', 'phone', 'contact_name', 'message', 'message_type']);

        if ($newMessages->isEmpty()) {
            return;
        }

        $latestMessage = $newMessages->last();
        $this->lastInboundMessageId = (int) $newMessages->max('id');
        $this->dispatch(
            'whatsapp-message-received',
            messageId: $latestMessage->id,
            phone: $latestMessage->phone,
        );
    }

    public function render(): View
    {
        $unreadCount = WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->count();
        $recentMessages = WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->latest('received_at')
            ->latest('id')
            ->limit(6)
            ->get();
        $openClaims = PostalClaim::query()
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        return view('livewire.whatsapp-notifications', [
            'unreadCount' => $unreadCount,
            'recentMessages' => $recentMessages,
            'openClaims' => $openClaims,
        ]);
    }
}
