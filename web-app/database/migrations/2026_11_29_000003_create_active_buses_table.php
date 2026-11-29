<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('active_buses', function (Blueprint $table) {
            $table->id();
            $table->string('bus_code', 32)->unique();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->string('direction');
            $table->string('nearest_landmark');
            $table->string('crowd_level', 24)->default('medium');
            $table->decimal('predicted_lat', 10, 6);
            $table->decimal('predicted_lng', 10, 6);
            $table->float('confidence')->default(0.85);
            $table->unsignedInteger('eta_next_stop_minutes')->default(5);
            $table->json('downstream_etas_json')->nullable();
            $table->timestamp('last_reported_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('active_buses');
    }
};
