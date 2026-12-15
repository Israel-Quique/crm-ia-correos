<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PostalClaim;
use App\Models\PostalEvent;
use App\Models\PostalPackage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function __invoke(Request $request): View
    {
        [$from, $to] = $this->reportDates($request);
        $staleDays = $this->staleDays($request);

        return view('reports.index', [
            ...$this->dateRangeData($from, $to),
            'staleDays' => $staleDays,
            'categoryLabels' => $this->claimCategoryLabels(),
            'overview' => $this->overviewReport($from, $to, $staleDays),
        ]);
    }

    public function claims(Request $request): View
    {
        [$from, $to] = $this->reportDates($request);

        return view('reports.claims', $this->claimsData($from, $to));
    }

    public function claimsPdf(Request $request): Response
    {
        [$from, $to] = $this->reportDates($request);

        return $this->downloadPdf(
            'reports.pdf.claims',
            $this->claimsData($from, $to),
            "reporte-reclamos-{$from->toDateString()}-{$to->toDateString()}.pdf",
        );
    }

    public function campaigns(Request $request): View
    {
        [$from, $to] = $this->reportDates($request);

        return view('reports.campaigns', $this->campaignsData($from, $to));
    }

    public function campaignsPdf(Request $request): Response
    {
        [$from, $to] = $this->reportDates($request);

        return $this->downloadPdf(
            'reports.pdf.campaigns',
            $this->campaignsData($from, $to),
            "reporte-campanas-{$from->toDateString()}-{$to->toDateString()}.pdf",
        );
    }

    public function stagnation(Request $request): View
    {
        $staleDays = $this->staleDays($request);

        return view('reports.stagnation', $this->stagnationData($staleDays));
    }

    public function stagnationPdf(Request $request): Response
    {
        $staleDays = $this->staleDays($request);

        return $this->downloadPdf(
            'reports.pdf.stagnation',
            $this->stagnationData($staleDays),
            "reporte-antiguedad-{$staleDays}-dias.pdf",
        );
    }

    public function audit(Request $request): View
    {
        [$from, $to] = $this->reportDates($request);

        return view('reports.audit', $this->auditData($from, $to));
    }

    public function auditPdf(Request $request): Response
    {
        [$from, $to] = $this->reportDates($request);

        return $this->downloadPdf(
            'reports.pdf.audit',
            $this->auditData($from, $to),
            "reporte-auditoria-{$from->toDateString()}-{$to->toDateString()}.pdf",
        );
    }

    private function claimsData(Carbon $from, Carbon $to): array
    {
        return [
            ...$this->dateRangeData($from, $to),
            'categoryLabels' => $this->claimCategoryLabels(),
            'claimStatusLabels' => [
                'open' => 'Abierto',
                'in_progress' => 'En curso',
                'resolved' => 'Resuelto',
                'closed' => 'Cerrado',
            ],
            'claimsReport' => $this->claimsReport($from, $to),
        ];
    }

    private function claimCategoryLabels(): array
    {
        return [
            'delay' => 'Demora',
            'damage' => 'Daño',
            'loss' => 'Pérdida',
            'missing' => 'Faltante',
            'wrong_delivery' => 'Entrega incorrecta',
            'other' => 'Otro',
        ];
    }

    private function campaignsData(Carbon $from, Carbon $to): array
    {
        return [
            ...$this->dateRangeData($from, $to),
            'campaignReport' => $this->campaignReport($from, $to),
        ];
    }

    private function stagnationData(int $staleDays): array
    {
        return [
            'staleDays' => $staleDays,
            'stagnationReport' => $this->stagnationReport(now()->subDays($staleDays)),
        ];
    }

    private function auditData(Carbon $from, Carbon $to): array
    {
        return [
            ...$this->dateRangeData($from, $to),
            'auditReport' => $this->auditReport($from, $to),
        ];
    }

    private function overviewReport(Carbon $from, Carbon $to, int $staleDays): array
    {
        $claims = PostalClaim::query()->whereBetween('created_at', [$from, $to]);
        $durationExpression = $this->resolutionDurationExpression();
        $averageResolutionHours = $durationExpression === null
            ? null
            : (clone $claims)
                ->whereIn('status', ['resolved', 'closed'])
                ->whereNotNull('resolved_at')
                ->whereColumn('resolved_at', '>=', 'created_at')
                ->selectRaw("AVG({$durationExpression}) AS average_hours")
                ->value('average_hours');

        $campaigns = $this->campaignReport($from, $to);
        $acceptedMessages = array_sum(array_map(
            fn (array $campaign): int => $campaign['sent'] + $campaign['delivered'] + $campaign['read'],
            $campaigns['campaigns'],
        ));

        $staleCutoff = now()->subDays($staleDays);
        $stalePackages = PostalPackage::query()
            ->where(fn ($query) => $query->whereNull('updated_at_api')->orWhere('updated_at_api', '<=', $staleCutoff));
        $stalePackageCount = (clone $stalePackages)->count();
        $totalPackages = PostalPackage::query()->count();
        $auditLogs = AuditLog::query()->whereBetween('created_at', [$from, $to]);

        return [
            'claims' => [
                'total' => (clone $claims)->count(),
                'open' => (clone $claims)->whereIn('status', ['open', 'in_progress'])->count(),
                'resolved' => (clone $claims)->whereIn('status', ['resolved', 'closed'])->count(),
                'averageResolutionHours' => $averageResolutionHours === null ? null : round((float) $averageResolutionHours, 1),
                'topCategories' => (clone $claims)
                    ->selectRaw('category, COUNT(*) AS total')
                    ->groupBy('category')
                    ->orderByDesc('total')
                    ->get(),
            ],
            'campaigns' => [
                ...$campaigns,
                'deliveryPercentage' => $acceptedMessages === 0
                    ? null
                    : round(($campaigns['delivered'] / $acceptedMessages) * 100, 1),
            ],
            'stagnation' => [
                'stale' => $stalePackageCount,
                'total' => $totalPackages,
                'recent' => max(0, $totalPackages - $stalePackageCount),
                'missingEventDate' => (clone $stalePackages)->whereNull('updated_at_api')->count(),
                'staleSync' => PostalPackage::query()
                    ->where(fn ($query) => $query->whereNull('last_synced_at')->orWhere('last_synced_at', '<=', $staleCutoff))
                    ->count(),
            ],
            'audit' => [
                'total' => (clone $auditLogs)->count(),
                'categories' => (clone $auditLogs)->select('category')->distinct()->count('category'),
                'byCategory' => (clone $auditLogs)
                    ->selectRaw("COALESCE(NULLIF(TRIM(category), ''), 'Sin categoría') AS category, COUNT(*) AS total")
                    ->groupByRaw("COALESCE(NULLIF(TRIM(category), ''), 'Sin categoría')")
                    ->orderByDesc('total')
                    ->get(),
            ],
        ];
    }

    private function staleDays(Request $request): int
    {
        $filters = $request->validate([
            'stale_days' => ['nullable', 'integer', 'between:1,365'],
        ]);

        return (int) ($filters['stale_days'] ?? 7);
    }

    private function downloadPdf(string $view, array $data, string $filename): Response
    {
        return Pdf::loadView($view, [...$data, 'generatedAt' => now()])
            ->setPaper('a4', 'landscape')
            ->setOption(['defaultFont' => 'DejaVu Sans'])
            ->download($filename);
    }

    private function reportDates(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return [
            Carbon::parse($filters['from'] ?? now()->startOfMonth())->startOfDay(),
            Carbon::parse($filters['to'] ?? now())->endOfDay(),
        ];
    }

    private function dateRangeData(Carbon $from, Carbon $to): array
    {
        return compact('from', 'to');
    }

    private function claimsReport(Carbon $from, Carbon $to): array
    {
        $claims = PostalClaim::query()->whereBetween('created_at', [$from, $to]);
        $total = (clone $claims)->count();
        $open = (clone $claims)->whereIn('status', ['open', 'in_progress'])->count();
        $resolved = (clone $claims)->whereIn('status', ['resolved', 'closed'])->count();
        $linked = (clone $claims)->whereNotNull('postal_package_id')->count();
        $durationExpression = $this->resolutionDurationExpression();
        $averageResolutionHours = $durationExpression === null
            ? null
            : (clone $claims)
                ->whereIn('status', ['resolved', 'closed'])
                ->whereNotNull('resolved_at')
                ->whereColumn('resolved_at', '>=', 'created_at')
                ->selectRaw("AVG({$durationExpression}) AS average_hours")
                ->value('average_hours');

        $latestEventName = PostalEvent::query()
            ->select('event_name')
            ->whereColumn('postal_events.postal_package_id', 'postal_claims.postal_package_id')
            ->whereColumn('postal_events.event_at', '<=', 'postal_claims.created_at')
            ->whereNotNull('postal_events.event_at')
            ->orderByDesc('postal_events.event_at')
            ->orderByDesc('postal_events.id')
            ->limit(1);
        $latestEventAt = PostalEvent::query()
            ->select('event_at')
            ->whereColumn('postal_events.postal_package_id', 'postal_claims.postal_package_id')
            ->whereColumn('postal_events.event_at', '<=', 'postal_claims.created_at')
            ->whereNotNull('postal_events.event_at')
            ->orderByDesc('postal_events.event_at')
            ->orderByDesc('postal_events.id')
            ->limit(1);

        return [
            'total' => $total,
            'open' => $open,
            'resolved' => $resolved,
            'linked' => $linked,
            'unlinked' => max(0, $total - $linked),
            'linkedPercentage' => $total === 0 ? null : round(($linked / $total) * 100, 1),
            'averageResolutionHours' => $averageResolutionHours === null ? null : round((float) $averageResolutionHours, 1),
            'byCategory' => (clone $claims)
                ->selectRaw('category, COUNT(*) AS total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
            'byStatus' => (clone $claims)
                ->selectRaw("COALESCE(NULLIF(TRIM(status), ''), 'unknown') AS status, COUNT(*) AS total")
                ->groupByRaw("COALESCE(NULLIF(TRIM(status), ''), 'unknown')")
                ->orderByDesc('total')
                ->get(),
            'byBranch' => DB::table('postal_claims')
                ->leftJoin('postal_packages', 'postal_packages.id', '=', 'postal_claims.postal_package_id')
                ->whereBetween('postal_claims.created_at', [$from, $to])
                ->selectRaw("COALESCE(NULLIF(TRIM(postal_packages.destination_branch), ''), 'Sin sucursal vinculada') AS branch, COUNT(*) AS total")
                ->groupByRaw("COALESCE(NULLIF(TRIM(postal_packages.destination_branch), ''), 'Sin sucursal vinculada')")
                ->orderByDesc('total')
                ->limit(10)
                ->get(),
            'recent' => PostalClaim::query()
                ->select('postal_claims.*')
                ->addSelect([
                    'previous_event_name' => $latestEventName,
                    'previous_event_at' => $latestEventAt,
                ])
                ->with('package:id,destination_branch,source,scope')
                ->whereBetween('postal_claims.created_at', [$from, $to])
                ->latest('postal_claims.created_at')
                ->limit(20)
                ->get(),
        ];
    }

    private function campaignReport(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('postal_campaign_messages as campaign_messages')
            ->leftJoin('postal_campaigns as campaigns', 'campaigns.id', '=', 'campaign_messages.postal_campaign_id')
            ->where(fn ($query) => $query
                ->whereBetween('campaign_messages.sent_at', [$from, $to])
                ->orWhere(fn ($fallback) => $fallback
                    ->whereNull('campaign_messages.sent_at')
                    ->whereBetween('campaign_messages.created_at', [$from, $to])))
            ->selectRaw(
                "campaigns.id AS campaign_id, COALESCE(campaigns.name, 'Campaña eliminada') AS campaign_name, LOWER(COALESCE(campaign_messages.status, 'unknown')) AS message_status, COUNT(*) AS total",
            )
            ->groupBy('campaigns.id', 'campaigns.name', 'campaign_messages.status')
            ->orderBy('campaign_name')
            ->get();

        $campaigns = [];
        foreach ($rows as $row) {
            $id = (string) $row->campaign_id;
            if (! isset($campaigns[$id])) {
                $campaigns[$id] = [
                    'name' => $row->campaign_name,
                    'total' => 0,
                    'sent' => 0,
                    'delivered' => 0,
                    'read' => 0,
                    'failed' => 0,
                    'pending' => 0,
                    'other' => 0,
                ];
            }

            $count = (int) $row->total;
            $campaigns[$id]['total'] += $count;
            $status = (string) $row->message_status;
            $bucket = match ($status) {
                'sent' => 'sent',
                'delivered' => 'delivered',
                'read' => 'read',
                'failed', 'failure', 'error', 'rejected', 'undelivered' => 'failed',
                'pending', 'queued', 'processing' => 'pending',
                default => 'other',
            };
            $campaigns[$id][$bucket] += $count;
        }

        $campaigns = array_values($campaigns);
        foreach ($campaigns as &$campaign) {
            $accepted = $campaign['sent'] + $campaign['delivered'] + $campaign['read'];
            $campaign['deliveryPercentage'] = $accepted === 0
                ? null
                : round((($campaign['delivered'] + $campaign['read']) / $accepted) * 100, 1);
            $campaign['readPercentage'] = $accepted === 0
                ? null
                : round(($campaign['read'] / $accepted) * 100, 1);
        }
        unset($campaign);
        usort($campaigns, fn (array $first, array $second): int => $second['total'] <=> $first['total']);

        return [
            'total' => array_sum(array_column($campaigns, 'total')),
            'delivered' => array_sum(array_map(fn (array $campaign): int => $campaign['delivered'] + $campaign['read'], $campaigns)),
            'sent' => array_sum(array_column($campaigns, 'sent')),
            'deliveredOnly' => array_sum(array_column($campaigns, 'delivered')),
            'read' => array_sum(array_column($campaigns, 'read')),
            'failed' => array_sum(array_column($campaigns, 'failed')),
            'pending' => array_sum(array_column($campaigns, 'pending')),
            'other' => array_sum(array_column($campaigns, 'other')),
            'campaigns' => $campaigns,
        ];
    }

    private function stagnationReport(Carbon $cutoff): array
    {
        $stalePackages = PostalPackage::query()
            ->where(fn ($query) => $query->whereNull('updated_at_api')->orWhere('updated_at_api', '<=', $cutoff));
        $totalPackages = PostalPackage::query()->count();
        $staleCount = (clone $stalePackages)->count();

        return [
            'cutoff' => $cutoff,
            'total' => $totalPackages,
            'stale' => $staleCount,
            'recent' => max(0, $totalPackages - $staleCount),
            'missingEventDate' => (clone $stalePackages)->whereNull('updated_at_api')->count(),
            'staleSync' => PostalPackage::query()
                ->where(fn ($query) => $query->whereNull('last_synced_at')->orWhere('last_synced_at', '<=', $cutoff))
                ->count(),
            'byBranch' => (clone $stalePackages)
                ->selectRaw("COALESCE(NULLIF(TRIM(destination_branch), ''), 'Sin sucursal') AS branch, source, scope, COUNT(*) AS total")
                ->groupByRaw("COALESCE(NULLIF(TRIM(destination_branch), ''), 'Sin sucursal'), source, scope")
                ->orderByDesc('total')
                ->limit(12)
                ->get(),
            'packages' => (clone $stalePackages)
                ->select(['id', 'tracking_number', 'source', 'scope', 'current_event', 'destination_branch', 'updated_at_api', 'last_synced_at'])
                ->orderByRaw('CASE WHEN updated_at_api IS NULL THEN 0 ELSE 1 END')
                ->orderBy('updated_at_api')
                ->limit(20)
                ->get(),
            'syncBySource' => PostalPackage::query()
                ->selectRaw('source, COUNT(*) AS total, MAX(last_synced_at) AS latest_sync')
                ->groupBy('source')
                ->orderBy('source')
                ->get(),
        ];
    }

    private function auditReport(Carbon $from, Carbon $to): array
    {
        $logs = AuditLog::query()->whereBetween('created_at', [$from, $to]);

        return [
            'total' => (clone $logs)->count(),
            'byCategory' => (clone $logs)
                ->selectRaw('category, COUNT(*) AS total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
            'byDay' => (clone $logs)
                ->selectRaw('DATE(created_at) AS activity_date, COUNT(*) AS total')
                ->groupByRaw('DATE(created_at)')
                ->orderByDesc('total')
                ->limit(14)
                ->get()
                ->sortBy('activity_date')
                ->values(),
            'recent' => (clone $logs)
                ->with('user:id,name')
                ->latest('created_at')
                ->limit(20)
                ->get(['id', 'user_id', 'action', 'category', 'description', 'created_at']),
        ];
    }

    private function resolutionDurationExpression(): ?string
    {
        return match (DB::connection()->getDriverName()) {
            'pgsql' => 'EXTRACT(EPOCH FROM (resolved_at - created_at)) / 3600.0',
            'mysql', 'mariadb' => 'TIMESTAMPDIFF(SECOND, created_at, resolved_at) / 3600.0',
            'sqlite' => '(julianday(resolved_at) - julianday(created_at)) * 24.0',
            default => null,
        };
    }
}
