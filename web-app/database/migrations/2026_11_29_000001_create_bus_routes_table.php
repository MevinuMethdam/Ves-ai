<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id();
            $table->string('route_number', 20)->unique();
            $table->string('name');
            $table->string('origin');
            $table->string('destination');
            $table->string('color_hex', 16)->default('#D97706');
            $table->unsignedInteger('estimated_trip_minutes')->default(55);
            $table->json('polyline_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_routes');
    }
};
