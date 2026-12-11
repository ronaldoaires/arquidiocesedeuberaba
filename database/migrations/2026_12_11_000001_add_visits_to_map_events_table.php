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
            $table->unsignedBigInteger('visits')->default(0);
        });
    }

    public function down(): void
    {
        if (DB::table('map_events')->where('visits', '>', 0)->exists()) {
            throw new RuntimeException('Preserve recorded map event visits before rolling back this migration.');
        }

        Schema::table('map_events', function (Blueprint $table): void {
            $table->dropColumn('visits');
        });
    }
};
