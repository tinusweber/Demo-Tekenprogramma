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
        Schema::create('scale_calibrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drawing_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('start_x', 12, 3);
            $table->decimal('start_y', 12, 3);
            $table->decimal('end_x', 12, 3);
            $table->decimal('end_y', 12, 3);
            $table->decimal('pixel_distance', 12, 3);
            $table->decimal('real_distance_cm', 12, 3);
            $table->decimal('pixels_per_cm', 12, 6);
            $table->timestamp('calibrated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scale_calibrations');
    }
};
