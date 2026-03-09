<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('epc_tag', 100);
            $table->unsignedInteger('antenna_no')->nullable();
            $table->enum('direction', ['in', 'out']);
            $table->timestamp('logged_at');
            // Links the OUT record back to its IN record for duration calculation
            $table->foreignId('paired_log_id')->nullable()->constrained('vehicle_logs')->nullOnDelete();

            $table->index('epc_tag');
            $table->index('vehicle_id');
            $table->index('logged_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_logs');
    }
};