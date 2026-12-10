<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('timekeeper_logs')) {
            Schema::create('timekeeper_logs', function (Blueprint $table) {
                $table->id();
                $table->string('log_code', 32)->unique();
                $table->string('bus_stand_name', 120)->index();
                $table->string('officer_badge_id', 80);
                $table->string('log_event_type', 60)->default('Stand Departure');
                $table->string('route_number', 20)->index();
                $table->string('corridor_direction', 160);
                $table->string('bus_plate', 32)->index();
                $table->string('operator_sector', 24)->index();
                $table->string('turn_number', 40)->nullable();
                $table->string('waybill_serial', 64)->nullable();
                $table->string('driver_info', 120)->nullable();
                $table->string('conductor_info', 120)->nullable();
                $table->string('scheduled_time', 24)->nullable();
                $table->timestamp('actual_logged_at')->useCurrent();
                $table->string('variance_status', 48)->default('On-Time');
                $table->integer('variance_minutes')->default(0);
                $table->string('crowd_level', 24)->default('medium');
                $table->text('headway_remarks')->nullable();
                $table->decimal('latitude', 10, 6)->nullable();
                $table->decimal('longitude', 10, 6)->nullable();
                $table->timestamps();
            });
        }

        // Strict Zero Dummy Data Rule: remove seeded BASELINE_SCHEDULE ("Updated 2 days ago") buses
        DB::table('active_buses')
            ->where('data_source', 'BASELINE_SCHEDULE')
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('timekeeper_logs');
    }
};
