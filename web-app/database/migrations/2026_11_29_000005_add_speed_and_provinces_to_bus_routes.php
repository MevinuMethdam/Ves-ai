<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_routes', function (Blueprint $table) {
            $table->string('provinces')->default('Western')->after('destination');
            $table->float('avg_speed_kmh')->default(30.0)->after('color_hex');
        });
    }

    public function down(): void
    {
        Schema::table('bus_routes', function (Blueprint $table) {
            $table->dropColumn(['provinces', 'avg_speed_kmh']);
        });
    }
};
