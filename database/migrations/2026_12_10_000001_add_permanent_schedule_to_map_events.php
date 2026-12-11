<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('map_events', function (Blueprint $table): void {
            $table->boolean('is_permanent')->default(false)->index();
            $table->json('weekly_schedule')->nullable();
            $table->dateTime('starts_at')->nullable()->change();
            $table->dateTime('ends_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('map_events')->whereNull('starts_at')->orWhereNull('ends_at')->exists()) {
            throw new RuntimeException('Cannot roll back while permanent map events without dates exist.');
        }

        Schema::table('map_events', function (Blueprint $table): void {
            $table->dateTime('starts_at')->nullable(false)->change();
            $table->dateTime('ends_at')->nullable(false)->change();
            $table->dropIndex(['is_permanent']);
            $table->dropColumn(['is_permanent', 'weekly_schedule']);
        });
    }
};
