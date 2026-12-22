<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $withinTransaction = false;

    public function up(): void
    {
        DB::statement('
            DELETE FROM postal_events
            WHERE event_at IS NOT NULL
            AND id NOT IN (
                SELECT keeper_id
                FROM (
                    SELECT MAX(id) AS keeper_id
                    FROM postal_events
                    WHERE event_at IS NOT NULL
                    GROUP BY postal_package_id, source_event, event_at
                ) AS duplicate_groups
            )
        ');

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('
                CREATE UNIQUE INDEX CONCURRENTLY IF NOT EXISTS postal_events_package_source_date_unique
                ON postal_events (postal_package_id, source_event, event_at)
                WHERE event_at IS NOT NULL
            ');

            return;
        }

        Schema::table('postal_events', function (Blueprint $table): void {
            $table->unique(
                ['postal_package_id', 'source_event', 'event_at'],
                'postal_events_package_source_date_unique',
            );
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX CONCURRENTLY IF EXISTS postal_events_package_source_date_unique');

            return;
        }

        Schema::table('postal_events', function (Blueprint $table): void {
            $table->dropUnique('postal_events_package_source_date_unique');
        });
    }
};
