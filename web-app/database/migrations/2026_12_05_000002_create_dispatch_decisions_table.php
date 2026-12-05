<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('recommendation_id', 64)->index();
            $table->string('route_number', 20)->index();
            $table->string('corridor', 160);
            $table->string('sector', 64)->default('SLTB + Private');
            $table->string('recommended_action', 255);
            $table->string('status', 32)->default('approved');
            $table->string('approved_by', 100)->default('NTC / SLTB Control Officer');
            $table->json('impact_snapshot_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_decisions');
    }
};
