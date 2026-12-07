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
        Schema::table('settings', function (Blueprint $table) {
            $table->string('app_name_ar')->nullable()->after('id');
            $table->string('app_name_en')->nullable()->after('app_name_ar');
            $table->string('splash_screen')->nullable()->after('logo');
            $table->string('primary_color', 7)->nullable()->after('splash_screen');
            $table->string('support_phone', 30)->nullable()->after('cancel_fee');
            $table->string('support_email')->nullable()->after('support_phone');
            $table->string('whatsapp_number', 30)->nullable()->after('support_email');
            $table->string('android_store_url')->nullable()->after('whatsapp_number');
            $table->string('ios_store_url')->nullable()->after('android_store_url');
            $table->string('min_android_version', 20)->nullable()->after('ios_store_url');
            $table->string('min_ios_version', 20)->nullable()->after('min_android_version');
            $table->boolean('force_update')->default(false)->after('min_ios_version');
            $table->boolean('maintenance_mode')->default(false)->after('force_update');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'app_name_ar',
                'app_name_en',
                'splash_screen',
                'primary_color',
                'support_phone',
                'support_email',
                'whatsapp_number',
                'android_store_url',
                'ios_store_url',
                'min_android_version',
                'min_ios_version',
                'force_update',
                'maintenance_mode',
            ]);
        });
    }
};
