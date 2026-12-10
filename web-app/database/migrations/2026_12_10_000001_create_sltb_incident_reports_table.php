<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sltb_incident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 32)->unique();
            $table->string('anonymous_device_hash', 128)->index();
            $table->string('hardware_fingerprint_hash', 128)->nullable()->index();
            $table->string('bus_plate', 32)->index();
            $table->string('route_number', 24)->nullable()->index();
            $table->json('incident_types');
            $table->string('severity', 24)->default('high');
            $table->string('incident_location', 160)->nullable();
            $table->text('description')->nullable();
            $table->longText('photo_evidence')->nullable();
            $table->boolean('privacy_shield_applied')->default(false);
            $table->unsignedInteger('privacy_masked_faces')->default(0);
            $table->string('status', 32)->default('NEW_INCIDENT')->index();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sltb_incident_reports');
    }
};
