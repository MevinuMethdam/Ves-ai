<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unserved_passenger_demands', function (Blueprint $table) {
            if (! Schema::hasColumn('unserved_passenger_demands', 'crowd_situation')) {
                $table->string('crowd_situation', 80)->nullable()->after('event');
            }
            if (! Schema::hasColumn('unserved_passenger_demands', 'bus_plate')) {
                $table->string('bus_plate', 32)->nullable()->after('direction');
            }
            if (! Schema::hasColumn('unserved_passenger_demands', 'anonymous_device_hash')) {
                $table->string('anonymous_device_hash', 128)->nullable()->index()->after('reporter_source');
            }
            if (! Schema::hasColumn('unserved_passenger_demands', 'community_points_awarded')) {
                $table->unsignedInteger('community_points_awarded')->default(15)->after('confidence');
            }
        });

        Schema::table('sltb_incident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('sltb_incident_reports', 'community_points_awarded')) {
                $table->unsignedInteger('community_points_awarded')->default(20)->after('privacy_masked_faces');
            }
        });

        if (! Schema::hasTable('anonymous_community_profiles')) {
            Schema::create('anonymous_community_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('anonymous_device_hash', 128)->unique();
                $table->unsignedInteger('points_total')->default(0);
                $table->unsignedInteger('reports_count')->default(0);
                $table->timestamp('last_contribution_at')->nullable();
                $table->timestamps();
            });
        }

        // Remove legacy seeded placeholder commuter reports (Zero Dummy Data Rule)
        DB::table('commuter_reports')
            ->whereIn('raw_input', [
                '138 bus ekak dan Maharagama pass kara Pettah paththata, katenna senaga',
                'Ves Privacy Shield scan — Route 01 Kandy intercity bus at Kegalle',
                '87 Jaffna express passed Vavuniya with plenty of seats',
            ])
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('anonymous_community_profiles');

        Schema::table('sltb_incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('sltb_incident_reports', 'community_points_awarded')) {
                $table->dropColumn('community_points_awarded');
            }
        });

        Schema::table('unserved_passenger_demands', function (Blueprint $table) {
            foreach (['crowd_situation', 'bus_plate', 'anonymous_device_hash', 'community_points_awarded'] as $col) {
                if (Schema::hasColumn('unserved_passenger_demands', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
