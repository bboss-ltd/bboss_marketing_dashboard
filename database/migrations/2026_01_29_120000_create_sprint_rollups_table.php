<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sprint_rollups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sprint_id')->constrained();
            $table->dateTime('bucket_at');
            $table->enum('granularity', ['hour', 'day']);
            $table->integer('scope_points')->default(0);
            $table->integer('done_points')->default(0);
            $table->integer('remaining_points')->default(0);
            $table->integer('cards_added')->default(0);
            $table->integer('cards_removed')->default(0);
            $table->integer('estimate_delta')->default(0);
            $table->timestamps();

            $table->unique(['sprint_id', 'granularity', 'bucket_at']);
            $table->index(['sprint_id', 'granularity']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sprint_rollups');
    }
};
