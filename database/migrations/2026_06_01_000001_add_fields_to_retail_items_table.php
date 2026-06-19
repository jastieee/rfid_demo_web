<?php

use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\Schema;

return new class extends Migration

{

    public function up(): void

    {

        Schema::table('retail_items', function (Blueprint $table) {

            $table->string('brand', 100)->nullable()->after('category');

            $table->decimal('cost_price', 10, 2)->nullable()->after('price');

            $table->string('unit', 30)->nullable()->default('pcs')->after('cost_price');

            $table->string('supplier', 150)->nullable()->after('unit');

            $table->text('description')->nullable()->after('supplier');

            $table->index('brand');

        });

    }

    public function down(): void

    {

        Schema::table('retail_items', function (Blueprint $table) {

            $table->dropIndex(['brand']);

            $table->dropColumn(['brand', 'cost_price', 'unit', 'supplier', 'description']);

        });

    }

};