<?php

namespace App\Livewire;

use App\Models\EmailMessage;
use App\Models\PostalPackage;
use App\Models\WhatsAppMessage;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    public function getResultsProperty(): array
    {
        $term = trim($this->query);
        if (mb_strlen($term) < 2) {
            return ['packages' => collect(), 'emails' => collect(), 'conversations' => collect(), 'phonePackages' => collect()];
        }

        $pattern = '%'.$term.'%';
        $digits = preg_replace('/\D+/', '', $term) ?? '';
        $phonePatterns = [$pattern];
        if ($digits !== '') {
            $phonePatterns[] = '%'.$digits.'%';
            if (strlen($digits) > 8) {
                $phonePatterns[] = '%'.substr($digits, -8).'%';
            }
        }
        $phonePatterns = array_values(array_unique($phonePatterns));

        $packages = PostalPackage::query()
            ->where(function (Builder $query) use ($pattern, $phonePatterns): void {
                foreach (['tracking_number', 'sender', 'recipient', 'email'] as $column) {
                    $query->orWhereLike($column, $pattern);
                }
                foreach (['phone', 'origin_phone', 'cds_phone'] as $column) {
                    foreach ($phonePatterns as $phonePattern) {
                        $query->orWhereLike($column, $phonePattern);
                    }
                }
            })
            ->orderByDesc('updated_at_api')
            ->limit(5)
            ->get([
                'id', 'scope', 'tracking_number', 'sender', 'recipient', 'email',
                'phone', 'origin_phone', 'cds_phone', 'current_event',
            ]);

        $emails = EmailMessage::query()
            ->where(function (Builder $query) use ($pattern): void {
                $query->whereLike('sender', $pattern)
                    ->orWhereLike('recipient', $pattern)
                    ->orWhereLike('subject', $pattern);
            })
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'direction', 'sender', 'recipient', 'subject', 'created_at']);

        $conversations = WhatsAppMessage::query()
            ->select('phone')
            ->selectRaw('MAX(contact_name) as contact_name')
            ->selectRaw('MAX(received_at) as last_message_at')
            ->where(function (Builder $query) use ($pattern, $phonePatterns): void {
                $query->whereLike('contact_name', $pattern);
                foreach ($phonePatterns as $phonePattern) {
                    $query->orWhereLike('phone', $phonePattern);
                }
            })
            ->groupBy('phone')
            ->orderByDesc('last_message_at')
            ->limit(5)
            ->get();

        $phonePackages = PostalPackage::query()
            ->where(function (Builder $query) use ($phonePatterns): void {
                foreach (['phone', 'origin_phone', 'cds_phone'] as $column) {
                    foreach ($phonePatterns as $phonePattern) {
                        $query->orWhereLike($column, $phonePattern);
                    }
                }
            })
            ->orderByDesc('updated_at_api')
            ->limit(5)
            ->get(['id', 'scope', 'tracking_number', 'recipient', 'phone', 'origin_phone', 'cds_phone']);

        return compact('packages', 'emails', 'conversations', 'phonePackages');
    }

    public function render()
    {
        return view('livewire.global-search');
    }
}
