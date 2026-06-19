<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retail_tag_locations', function (Blueprint $table) {
            $table->id();
            $table->string('epc_tag', 100)->unique();
            $table->foreignId('retail_item_id')->constrained('retail_items')->onDelete('cascade');
            $table->enum('zone', [
                'sales_floor',
                'stockroom',
                'display_window',
                'fitting_room',
                'unknown',
            ])->default('stockroom');
            $table->unsignedInteger('antenna_no')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->enum('updated_by', ['manual', 'rfid_scan'])->default('manual');
            $table->timestamps();

            $table->index('zone');
            $table->index('epc_tag');
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_tag_locations');
    }
};