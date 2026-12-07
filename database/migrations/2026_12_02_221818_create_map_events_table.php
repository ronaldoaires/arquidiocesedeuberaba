<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('map_events', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('organizer_name')->nullable();
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->index();
            $table->string('venue_name')->nullable();
            $table->string('address');
            $table->string('city');
            $table->string('state', 2);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('map_events');
    }
};
