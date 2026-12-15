<?php

namespace App\Services;

use App\Models\PaymentVerification;
use App\Models\PostalClaim;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;

class DashboardKpiService
{
    private const CLAIM_SLA_HOURS = 48;

    private const CONVERSATION_GAP_HOURS = 24;

    public function forPeriod(Carbon $since): array
    {
        return [
            'first_response' => $this->firstResponse($since),
            'claims' => $this->claims($since),
            'payments' => $this->payments($since),
            'automatic_replies' => $this->automaticReplies($since),
        ];
    }

    private function firstResponse(Carbon $since): array
    {
        $messages = WhatsAppMessage::query()
            ->whereNotNull('phone')
            ->where(function ($query): void {
                $query->where('direction', 'inbound')
                    ->orWhere(function ($outbound): void {
                        $outbound->where('direction', 'outbound')
                            ->whereIn('status', ['sent', 'delivered', 'read', 'replied']);
                    });
            })
            ->whereRaw('COALESCE(received_at, created_at) >= ?', [
                $since->copy()->subHours(self::CONVERSATION_GAP_HOURS)->toDateTimeString(),
            ])
            ->whereRaw('COALESCE(received_at, created_at) <= ?', [now()->toDateTimeString()])
            ->orderBy('phone')
            ->orderByRaw('COALESCE(received_at, created_at)')
            ->orderBy('id')
            ->get(['phone', 'direction', 'status', 'received_at', 'created_at'])
            ->groupBy('phone');

        $responseMinutes = [];
        $conversations = 0;

        foreach ($messages as $phoneMessages) {
            $firstInboundAt = null;

            foreach ($phoneMessages as $message) {
                $messageAt = $message->received_at ?? $message->created_at;

                if ($message->direction === 'inbound') {
                    if ($firstInboundAt === null
                        || $firstInboundAt->diffInSeconds($messageAt) > self::CONVERSATION_GAP_HOURS * 3600) {
                        $firstInboundAt = $messageAt;
                        if ($firstInboundAt->greaterThanOrEqualTo($since)) {
                            $conversations++;
                        }
                    }

                    continue;
                }

                if ($firstInboundAt === null) {
                    continue;
                }

                $elapsedSeconds = $firstInboundAt->diffInSeconds($messageAt);
                if ($elapsedSeconds <= self::CONVERSATION_GAP_HOURS * 3600) {
                    if ($firstInboundAt->greaterThanOrEqualTo($since)) {
                        $responseMinutes[] = $elapsedSeconds / 60;
                    }
                    $firstInboundAt = null;
                } else {
                    $firstInboundAt = null;
                }
            }
        }

        sort($responseMinutes);
        $count = count($responseMinutes);

        return [
            'median_minutes' => $count === 0 ? null : round($this->median($responseMinutes), 1),
            'p90_minutes' => $count === 0 ? null : round($responseMinutes[(int) ceil($count * 0.9) - 1], 1),
            'responded' => $count,
            'unanswered' => max(0, $conversations - $count),
        ];
    }

    private function median(array $values): float
    {
        $middle = intdiv(count($values), 2);

        return count($values) % 2 === 0
            ? ($values[$middle - 1] + $values[$middle]) / 2
            : $values[$middle];
    }

    private function claims(Carbon $since): array
    {
        $now = now();
        $slaSeconds = self::CLAIM_SLA_HOURS * 3600;
        $claims = PostalClaim::query()
            ->whereBetween('created_at', [$since, $now])
            ->get(['created_at', 'status', 'resolved_at']);

        $slaDenominator = 0;
        $resolvedWithinSla = 0;
        $openAges = [];
        $overdueOpen = 0;
        $missingResolutionDate = 0;

        foreach ($claims as $claim) {
            $createdAt = $claim->created_at;

            if (in_array($claim->status, ['resolved', 'closed'], true)) {
                if (! $claim->resolved_at || $claim->resolved_at->lt($createdAt)) {
                    $missingResolutionDate++;

                    continue;
                }

                $slaDenominator++;
                if ($createdAt->diffInSeconds($claim->resolved_at) <= $slaSeconds) {
                    $resolvedWithinSla++;
                }

                continue;
            }

            if (in_array($claim->status, ['open', 'in_progress'], true)) {
                $ageSeconds = max(0, $createdAt->diffInSeconds($now));
                $openAges[] = $ageSeconds / 3600;

                if ($ageSeconds >= $slaSeconds) {
                    $overdueOpen++;
                    $slaDenominator++;
                }
            }
        }

        return [
            'sla_percentage' => $slaDenominator === 0 ? null : round(($resolvedWithinSla / $slaDenominator) * 100, 1),
            'resolved_within_sla' => $resolvedWithinSla,
            'sla_denominator' => $slaDenominator,
            'outside_sla' => max(0, $slaDenominator - $resolvedWithinSla),
            'open' => count($openAges),
            'overdue_open' => $overdueOpen,
            'average_open_hours' => $openAges === [] ? null : round(array_sum($openAges) / count($openAges), 1),
            'oldest_open_hours' => $openAges === [] ? null : round(max($openAges), 1),
            'missing_resolution_date' => $missingResolutionDate,
        ];
    }

    private function payments(Carbon $since): array
    {
        $reviews = PaymentVerification::query()
            ->with('message:id,created_at')
            ->whereBetween('reviewed_at', [$since, now()])
            ->whereIn('status', ['verified', 'not_payment'])
            ->get(['id', 'whatsapp_message_id', 'status', 'reviewed_at']);

        $verified = $reviews->where('status', 'verified')->count();
        $notPayment = $reviews->where('status', 'not_payment')->count();
        $reviewed = $verified + $notPayment;
        $reviewHours = $reviews
            ->filter(fn (PaymentVerification $review): bool => $review->message?->created_at
                && $review->reviewed_at
                && $review->reviewed_at->greaterThanOrEqualTo($review->message->created_at))
            ->map(fn (PaymentVerification $review): float => $review->message->created_at->diffInSeconds($review->reviewed_at) / 3600);

        return [
            'pending' => WhatsAppMessage::query()
                ->paymentProofCandidate()
                ->whereDoesntHave('paymentVerification')
                ->count(),
            'reviewed' => $reviewed,
            'verified' => $verified,
            'not_payment' => $notPayment,
            'verified_percentage' => $reviewed === 0 ? null : round(($verified / $reviewed) * 100, 1),
            'not_payment_percentage' => $reviewed === 0 ? null : round(($notPayment / $reviewed) * 100, 1),
            'average_review_hours' => $reviewHours->isEmpty() ? null : round($reviewHours->avg(), 1),
        ];
    }

    private function automaticReplies(Carbon $since): array
    {
        $counts = WhatsAppMessage::query()
            ->where('direction', 'inbound')
            ->whereIn('auto_reply_status', ['sent', 'failed', 'processing'])
            ->whereRaw('COALESCE(received_at, created_at) >= ?', [$since->toDateTimeString()])
            ->whereRaw('COALESCE(received_at, created_at) <= ?', [now()->toDateTimeString()])
            ->selectRaw('auto_reply_status, COUNT(*) AS total')
            ->groupBy('auto_reply_status')
            ->pluck('total', 'auto_reply_status');

        $sent = (int) ($counts['sent'] ?? 0);
        $failed = (int) ($counts['failed'] ?? 0);
        $processing = (int) ($counts['processing'] ?? 0);
        $attempted = $sent + $failed;

        return [
            'sent' => $sent,
            'failed' => $failed,
            'processing' => $processing,
            'attempted' => $attempted,
            'success_percentage' => $attempted === 0 ? null : round(($sent / $attempted) * 100, 1),
            'failure_percentage' => $attempted === 0 ? null : round(($failed / $attempted) * 100, 1),
        ];
    }
}
