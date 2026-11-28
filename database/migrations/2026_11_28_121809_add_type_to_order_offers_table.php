<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_offers', function (Blueprint $table) {
            $table->string('type')->nullable();
        });

        DB::table('order_offers')->update([
            'type' => DB::raw('(SELECT type FROM orders WHERE orders.id = order_offers.order_id)'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_offers', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
