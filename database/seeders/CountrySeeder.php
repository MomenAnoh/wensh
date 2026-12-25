<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $countries = [
            ['name_ar' => 'مصر', 'name_en' => 'Egypt', 'phone_code' => '+20', 'flag' => 'eg'],
            ['name_ar' => 'السعودية', 'name_en' => 'Saudi Arabia', 'phone_code' => '+966', 'flag' => 'sa'],
            ['name_ar' => 'الإمارات', 'name_en' => 'United Arab Emirates', 'phone_code' => '+971', 'flag' => 'ae'],
            ['name_ar' => 'الكويت', 'name_en' => 'Kuwait', 'phone_code' => '+965', 'flag' => 'kw'],
            ['name_ar' => 'قطر', 'name_en' => 'Qatar', 'phone_code' => '+974', 'flag' => 'qa'],
            ['name_ar' => 'البحرين', 'name_en' => 'Bahrain', 'phone_code' => '+973', 'flag' => 'bh'],
            ['name_ar' => 'عُمان', 'name_en' => 'Oman', 'phone_code' => '+968', 'flag' => 'om'],
            ['name_ar' => 'الأردن', 'name_en' => 'Jordan', 'phone_code' => '+962', 'flag' => 'jo'],
        ];

        foreach ($countries as $attributes) {
            $flag = $attributes['flag'];
            unset($attributes['flag']);
            $country = Country::query()->firstOrCreate(['phone_code' => $attributes['phone_code']], $attributes);

            if ($country->logo === null) {
                $country->update(['logo' => $this->storeFlag($flag)]);
            }
        }
    }

    private function storeFlag(string $flag): string
    {
        return Storage::disk('public')->putFileAs(
            'countries',
            new File(database_path("seeders/flags/{$flag}.png")),
            "{$flag}.png",
        );
    }
}
