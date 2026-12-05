<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unserved_passenger_demands', function (Blueprint $table) {
            $table->id();
            $table->string('route', 20)->index();
            $table->string('stop', 120)->index();
            $table->string('direction', 120);
            $table->string('event', 32)->default('BUS_FULL');
            $table->string('left_behind_range', 16)->default('4-10');
            $table->unsignedInteger('estimated_count')->default(7);
            $table->string('language', 16)->default('si');
            $table->string('verification', 24)->default('pending');
            $table->string('dedup_group_key', 160)->index();
            $table->string('reporter_source', 40)->default('commuter_tap');
            $table->text('raw_input')->nullable();
            $table->decimal('confidence', 4, 2)->default(0.78);
            $table->timestamp('reported_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unserved_passenger_demands');
    }
};
