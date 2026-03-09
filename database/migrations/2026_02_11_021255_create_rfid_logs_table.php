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
        Schema::create('rfid_logs', function (Blueprint $table) {
            $table->id();
            $table->string('method', 10)->nullable();
            $table->longText('headers')->nullable();
            $table->longText('raw_body')->nullable();
            $table->json('json_body')->nullable();
            $table->longText('form_body')->nullable();
            $table->timestamps();
            
            // Indexes for better query performance
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rfid_logs');
    }
};