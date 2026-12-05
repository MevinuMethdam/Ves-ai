<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unified_bus_routes', function (Blueprint $table) {
            $table->id();
            $table->string('route_number', 32)->unique();
            $table->string('origin');
            $table->string('destination');
            $table->json('corridor_stops');
            $table->decimal('normal_fare_lkr', 8, 2)->nullable();
            $table->decimal('semi_luxury_fare_lkr', 8, 2)->nullable();
            $table->decimal('luxury_fare_lkr', 8, 2)->nullable();
            $table->string('operator_type', 64)->default('SLTB / Private');
            $table->string('source', 40)->default('NTC_TRANSIT_DATA');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unified_bus_routes');
    }
};
