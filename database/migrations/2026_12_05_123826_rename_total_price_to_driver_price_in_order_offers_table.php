<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_offers', function (Blueprint $table): void {
            $table->renameColumn('total_price', 'driver_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_offers', function (Blueprint $table): void {
            $table->renameColumn('driver_price', 'total_price');
        });
    }
};
