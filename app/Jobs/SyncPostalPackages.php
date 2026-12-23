<?php

namespace App\Jobs;

use App\Services\PostalApiSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SyncPostalPackages implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(
        public string $runId,
        public string $scope,
        public string $from,
        public string $to,
        public bool $force,
    ) {
    }

    public function handle(PostalApiSyncService $sync): void
    {
        Cache::put($this->cacheKey(), [
            'status' => 'running',
            'scope' => $this->scope,
        ], now()->addDay());

        $result = $sync->sync($this->scope, 1, $this->from, $this->to, $this->force);

        Cache::put($this->cacheKey(), [
            'status' => 'completed',
            'scope' => $this->scope,
            'result' => $result,
        ], now()->addDay());
    }

    public function failed(Throwable $exception): void
    {
        report($exception);

        Cache::put($this->cacheKey(), [
            'status' => 'failed',
            'scope' => $this->scope,
            'error' => $exception->getMessage(),
        ], now()->addDay());
    }

    private function cacheKey(): string
    {
        return 'postal-sync-run:'.$this->runId;
    }
}
