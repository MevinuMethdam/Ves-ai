<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commuter_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_route_id')->nullable()->constrained('bus_routes')->nullOnDelete();
            $table->string('route_number', 20);
            $table->string('modality', 32)->default('text');
            $table->text('raw_input')->nullable();
            $table->string('detected_destination')->nullable();
            $table->string('nearest_landmark')->nullable();
            $table->string('crowd_level', 24)->default('medium');
            $table->float('confidence')->default(0.8);
            $table->boolean('privacy_shield_applied')->default(false);
            $table->unsignedInteger('privacy_mask_count')->default(0);
            $table->json('agent_pipeline_json')->nullable();
            $table->decimal('predicted_lat', 10, 6)->nullable();
            $table->decimal('predicted_lng', 10, 6)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commuter_reports');
    }
};
