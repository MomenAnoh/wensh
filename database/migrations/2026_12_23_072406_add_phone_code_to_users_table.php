<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Calling codes used to split phones stored in the old E.164 format, longest first.
     *
     * @var list<string>
     */
    private const KNOWN_PHONE_CODES = ['+966', '+971', '+965', '+974', '+973', '+968', '+962', '+20'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone_code', 8)->nullable()->after('password');
        });

        foreach (self::KNOWN_PHONE_CODES as $phoneCode) {
            DB::table('users')
                ->whereNull('phone_code')
                ->where('phone', 'like', $phoneCode.'%')
                ->orderBy('id')
                ->each(function (object $user) use ($phoneCode): void {
                    DB::table('users')->where('id', $user->id)->update([
                        'phone_code' => $phoneCode,
                        'phone' => substr($user->phone, strlen($phoneCode)),
                    ]);
                });
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone']);
            $table->unique(['phone_code', 'phone']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone_code', 'phone']);
        });

        DB::table('users')
            ->whereNotNull('phone_code')
            ->orderBy('id')
            ->each(function (object $user): void {
                DB::table('users')->where('id', $user->id)->update([
                    'phone' => $user->phone_code.$user->phone,
                ]);
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('phone_code');
            $table->unique(['phone']);
        });
    }
};
