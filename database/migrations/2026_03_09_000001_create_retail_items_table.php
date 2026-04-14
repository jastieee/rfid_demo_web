<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retail_items', function (Blueprint $table) {
            $table->id();
            // $table->string('epc_tag', 100)->unique();   // unique per physical item
            $table->string('item_name', 150);
            $table->string('sku', 100)->unique();                 // NOT unique — many items share same SKU
            $table->string('category', 100)->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->timestamps();

            $table->index('sku');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_items');
    }
};