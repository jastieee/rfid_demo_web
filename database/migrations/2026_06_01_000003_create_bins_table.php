<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A bin is a physical container that travels from warehouse → store.
        // Each bin has a barcode label (bin_code) that staff scan on arrival.
        Schema::create('bins', function (Blueprint $table) {
            $table->id();
            $table->string('bin_code', 100)->unique();          // barcode on the bin label
            $table->string('description', 200)->nullable();
            $table->enum('status', [
                'at_warehouse',    // still in warehouse
                'in_transit',      // shipped, not yet received at store
                'received',        // confirmed received at store
            ])->default('at_warehouse');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index('bin_code');
            $table->index('status');
        });

        // Links which EPC tags are expected to be in a given bin.
        // Created at the warehouse before the bin is shipped.
        Schema::create('bin_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bin_id')
                  ->constrained('bins')
                  ->cascadeOnDelete();
            $table->string('epc_tag', 100);
            $table->string('sku', 100)->nullable();
            $table->enum('status', [
                'expected',    // should be in the bin
                'received',    // confirmed scanned at store
                'missing',     // expected but not found during store receiving
                'unexpected',  // found at store but not in manifest
            ])->default('expected');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['bin_id', 'epc_tag']);
            $table->index('epc_tag');
            $table->index(['bin_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bin_tags');
        Schema::dropIfExists('bins');
    }
};