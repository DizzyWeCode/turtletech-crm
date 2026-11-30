<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widen `quote_items.quantity` from integer to decimal(12,4).
     *
     * Catalog pricing multiplies slot and seat quantities (e.g. 1.5 hours from a fractional
     * bundle factor), and fractional quantities have been accepted by `QuoteService` since
     * the snapshot work. The integer column rejected every such line in MySQL strict mode,
     * and silently rounded them in lenient deployments.
     */
    public function up(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            $table->decimal('quantity', 12, 4)->default(0)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Any fractional quantities written since the widening are rounded down by MySQL's
     * integer conversion — acknowledged at rollback time, since 0.5-unit lines could not
     * have existed before this migration ran.
     */
    public function down(): void
    {
        Schema::table('quote_items', function (Blueprint $table) {
            $table->integer('quantity')->default(0)->nullable()->change();
        });
    }
};
