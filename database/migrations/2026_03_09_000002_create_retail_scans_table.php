<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retail_scans', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64);                        // groups scans per reading session
            $table->string('epc_tag', 100);                          // raw EPC that was read
            $table->foreignId('retail_item_id')
                  ->nullable()
                  ->constrained('retail_items')
                  ->nullOnDelete();                                   // null if EPC not registered
            $table->unsignedInteger('antenna_no')->nullable();
            $table->timestamp('scanned_at');                         // set by server on insert

            $table->index('session_id');
            $table->index('epc_tag');
            $table->unique(['session_id', 'epc_tag']);               // one EPC per session only
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_scans');
    }
};