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
        Schema::table('wenshes', function (Blueprint $table): void {
            $table->string('email')->nullable()->after('phone');
            $table->timestamp('phone_verified_at')->nullable()->after('password');
            $table->string('truck_image')->nullable()->after('lisensce_number');
            $table->string('truck_plate_number')->nullable()->after('truck_image');
            $table->unsignedInteger('coverage_radius_km')->nullable()->after('truck_image');
            $table->string('verification_status')->default('pending')->after('is_veryfaied')->index();
            $table->text('rejection_reason')->nullable()->after('verification_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wenshes', function (Blueprint $table): void {
            $table->dropIndex(['verification_status']);
            $table->dropColumn([
                'email', 'phone_verified_at', 'truck_image', 'truck_plate_number', 'coverage_radius_km',
                'verification_status', 'rejection_reason',
            ]);
        });
    }
};
