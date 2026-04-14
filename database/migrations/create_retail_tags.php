<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
Schema::create('retail_tags', function (Blueprint $table) {
    $table->id();
    $table->string('epc_tag', 100)->unique();
    $table->foreignId('retail_item_id')->constrained('retail_items')->onDelete('cascade');
    $table->string('sku', 100)->index();
    $table->timestamp('received_at')->nullable();
    $table->timestamps();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('retail_tags');
    }
};