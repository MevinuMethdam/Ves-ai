<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unified_bus_stops', function (Blueprint $table) {
            $table->id();
            $table->string('stop_id', 32)->unique();
            $table->string('external_id', 100)->nullable()->index();
            $table->string('name_en')->index();
            $table->string('name_si')->nullable();
            $table->string('name_ta')->nullable();
            $table->decimal('latitude', 10, 6)->index();
            $table->decimal('longitude', 10, 6)->index();
            $table->string('district', 100)->nullable()->index();
            $table->string('province', 100)->nullable()->index();
            $table->string('stop_type', 40)->default('Bus Halt');
            $table->text('route_numbers')->nullable();
            $table->string('direction', 120)->nullable();
            $table->string('operator', 80)->default('SLTB / Private');
            $table->boolean('shelter_available')->nullable();
            $table->boolean('bench_available')->nullable();
            $table->boolean('wheelchair_accessible')->nullable();
            $table->string('source', 40)->default('NSDI_GOV_LK');
            $table->string('confidence', 40)->default('OFFICIAL_NSDI');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unified_bus_stops');
    }
};
