<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeographyAndMarketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Governorates
        $cairoId = DB::table('governorates')->insertGetId([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'code' => 'CAI',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gizaId = DB::table('governorates')->insertGetId([
            'name_ar' => 'الجيزة',
            'name_en' => 'Giza',
            'code' => 'GIZ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $alexId = DB::table('governorates')->insertGetId([
            'name_ar' => 'الإسكندرية',
            'name_en' => 'Alexandria',
            'code' => 'ALX',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Cities
        $downtownCairoId = DB::table('cities')->insertGetId([
            'governorate_id' => $cairoId,
            'name_ar' => 'وسط البلد (الموسكي وعابدين)',
            'name_en' => 'Downtown (Attaba & Abdeen)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nasrCityId = DB::table('cities')->insertGetId([
            'governorate_id' => $cairoId,
            'name_ar' => 'مدينة نصر',
            'name_en' => 'Nasr City',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dokkiId = DB::table('cities')->insertGetId([
            'governorate_id' => $gizaId,
            'name_ar' => 'الدقي والمهندسين',
            'name_en' => 'Dokki & Mohandessin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $mansheyaId = DB::table('cities')->insertGetId([
            'governorate_id' => $alexId,
            'name_ar' => 'المنشية ومحطة الرمل',
            'name_en' => 'El Mansheya',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Markets
        // Pilot Market: Abdel Aziz Street
        DB::table('markets')->insert([
            'public_id' => (string) Str::ulid(),
            'city_id' => $downtownCairoId,
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'description_ar' => 'المركز التجاري الأكبر في مصر لتجارة الأجهزة الكهربائية والإلكترونيات والهواتف المحمولة بالجملة والقطاعي في قلب القاهرة.',
            'description_en' => 'Egypt\'s premier specialized district for electronics, mobile devices, and home appliances in Downtown Cairo.',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Secondary Market: El Bustan Tech Mall
        DB::table('markets')->insert([
            'public_id' => (string) Str::ulid(),
            'city_id' => $downtownCairoId,
            'name_ar' => 'مول البستان للكمبيوتر',
            'name_en' => 'El Bustan Computer Mall',
            'slug' => 'el-bustan-mall',
            'description_ar' => 'سوق الإلكترونيات وأجهزة الكمبيوتر وقطع الغيار في ميدان التحرير.',
            'description_en' => 'Specialized computer hardware, accessories, and electronics mall near Tahrir Square.',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
