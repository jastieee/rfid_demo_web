<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retail_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->index();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->string('discount_label', 100)->nullable();
            $table->decimal('total', 10, 2);
            $table->decimal('cash_tendered', 10, 2);
            $table->decimal('change', 10, 2);
            $table->timestamp('completed_at')->useCurrent();
            $table->index('completed_at');
        });

        // Snapshot of what was bought — decoupled from retail_items
        // so history stays correct even if items are later edited/deleted
        Schema::create('retail_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')
                  ->constrained('retail_transactions')
                  ->cascadeOnDelete();
            $table->string('epc_tag', 100);
            $table->string('item_name', 150);
            $table->string('sku', 100);
            $table->decimal('price', 10, 2)->nullable();
            $table->index('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_transaction_items');
        Schema::dropIfExists('retail_transactions');
    }
};