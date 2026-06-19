<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds decoded GS1 fields to retail_tags so a scanned EPC resolves to a
 * SKU + unit serial without re-decoding on every read.
 *
 * The composite unique index on (retail_item_id, serial) is the safety net
 * that makes auto + manual serial modes coexist: even under a race, two tags
 * for the same item can never share a serial.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retail_tags', function (Blueprint $table) {
            $table->string('gs1_scheme', 16)->nullable()->after('sku');
            $table->unsignedBigInteger('serial')->nullable()->after('gs1_scheme'); // SGTIN only
            $table->string('individual_asset_ref', 24)->nullable()->after('serial'); // GIAI only

            // One serial per item — prevents duplicate SGTIN units.
            $table->unique(['retail_item_id', 'serial'], 'retail_tags_item_serial_unique');
        });
    }

    public function down(): void
    {
        Schema::table('retail_tags', function (Blueprint $table) {
            $table->dropUnique('retail_tags_item_serial_unique');
            $table->dropColumn(['gs1_scheme', 'serial', 'individual_asset_ref']);
        });
    }
};
