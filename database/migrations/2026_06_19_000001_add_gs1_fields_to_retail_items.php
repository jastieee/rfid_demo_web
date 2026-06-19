<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds GS1 / SGTIN-GIAI identity fields to retail_items.
 *
 * A RetailItem now carries the GS1 identity of the *product type*:
 *   - scheme (SGTIN-96 or GIAI-96)
 *   - company prefix + item reference (+ partition)
 *   - a per-item serial counter for auto-commissioning unique tags
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retail_items', function (Blueprint $table) {
            $table->string('gs1_scheme', 16)->default('SGTIN-96')->after('sku');
            $table->unsignedTinyInteger('gs1_partition')->default(5)->after('gs1_scheme');
            $table->string('company_prefix', 14)->nullable()->after('gs1_partition');
            $table->string('item_reference', 14)->nullable()->after('company_prefix'); // SGTIN: ItemRef+Indicator
            $table->string('gtin', 14)->nullable()->after('item_reference');            // GTIN-14 (with check digit)
            // Per-item serial counter for auto-generated SGTIN tags. Manual values
            // bump this forward; uniqueness is enforced on retail_tags.
            $table->unsignedBigInteger('next_serial')->default(1)->after('gtin');

            $table->index('company_prefix');
            $table->index('gtin');
        });
    }

    public function down(): void
    {
        Schema::table('retail_items', function (Blueprint $table) {
            $table->dropIndex(['company_prefix']);
            $table->dropIndex(['gtin']);
            $table->dropColumn([
                'gs1_scheme',
                'gs1_partition',
                'company_prefix',
                'item_reference',
                'gtin',
                'next_serial',
            ]);
        });
    }
};
