<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('epc_tag', 100);
            $table->unsignedInteger('antenna_no')->nullable();
            $table->enum('direction', ['in', 'out']);
            $table->timestamp('logged_at');
            $table->foreignId('paired_log_id')->nullable()->constrained('person_attendance_logs')->nullOnDelete();
            $table->index(['person_id', 'logged_at']);
            $table->index('epc_tag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_attendance_logs');
    }
};
