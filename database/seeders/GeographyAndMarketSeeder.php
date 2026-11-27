<?php

namespace Database\Seeders;

use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GeographyAndMarketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Governorates
        $cairo = Governorate::firstOrCreate(
            ['code' => 'CAI'],
            ['name_ar' => 'القاهرة', 'name_en' => 'Cairo']
        );

        $giza = Governorate::firstOrCreate(
            ['code' => 'GIZ'],
            ['name_ar' => 'الجيزة', 'name_en' => 'Giza']
        );

        $alex = Governorate::firstOrCreate(
            ['code' => 'ALX'],
            ['name_ar' => 'الإسكندرية', 'name_en' => 'Alexandria']
        );

        // 2. Cities
        $downtownCairo = City::firstOrCreate(
            ['governorate_id' => $cairo->id, 'name_en' => 'Downtown (Attaba & Abdeen)'],
            ['name_ar' => 'وسط البلد (الموسكي وعابدين)']
        );

        $nasrCity = City::firstOrCreate(
            ['governorate_id' => $cairo->id, 'name_en' => 'Nasr City'],
            ['name_ar' => 'مدينة نصر']
        );

        $dokki = City::firstOrCreate(
            ['governorate_id' => $giza->id, 'name_en' => 'Dokki & Mohandessin'],
            ['name_ar' => 'الدقي والمهندسين']
        );

        $mansheya = City::firstOrCreate(
            ['governorate_id' => $alex->id, 'name_en' => 'El Mansheya'],
            ['name_ar' => 'المنشية ومحطة الرمل']
        );

        // 3. Markets
        $markets = [
            [
                'slug' => 'el-ataba',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'العتبة',
                'name_en' => 'El-Ataba',
                'description_ar' => 'أحد أكبر الأسواق التجارية المركزية في القاهرة لتجارة الملابس والأحذية والأدوات المنزلية والكهربائية بالجملة والقطاعي.',
                'description_en' => 'Central Cairo wholesale and retail hub for apparel, footwear, household goods, and everyday electronics.',
            ],
            [
                'slug' => 'el-mosky-market',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'الموسكي',
                'name_en' => 'El-Mosky',
                'description_ar' => 'سوق تاريخي عريق في قلب القاهرة يضم مئات المحلات المتخصصة في المستلزمات المنزلية والأجهزة والإكسسوارات بأسعار الجملة.',
                'description_en' => 'Historic wholesale and retail marketplace in central Cairo offering home essentials, gadgets, and trade goods.',
            ],
            [
                'slug' => 'abdel-aziz-street',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'شارع عبد العزيز',
                'name_en' => 'Abdel Aziz Street',
                'description_ar' => 'المركز التجاري الأكبر في مصر لتجارة الأجهزة الكهربائية والإلكترونيات والهواتف المحمولة بالجملة والقطاعي في قلب القاهرة.',
                'description_en' => 'Egypt\'s premier specialized district for electronics, mobile devices, and home appliances in Downtown Cairo.',
            ],
            [
                'slug' => 'el-bustan-mall',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'مول البستان للكمبيوتر',
                'name_en' => 'Al-Bustan Mall',
                'description_ar' => 'سوق الإلكترونيات وأجهزة الكمبيوتر وقطع الغيار في قلب وسط البلد بالقرب من ميدان التحرير.',
                'description_en' => 'Specialized computer hardware, laptops, accessories, and electronics mall near Tahrir Square.',
            ],
            [
                'slug' => 'wekalet-el-balah',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'وكالة البلح',
                'name_en' => 'Wekalet El-Balah',
                'description_ar' => 'السوق الأشهر في القاهرة للأزياء والملابس والأقمشة والمفروشات بأسعار تنافسية.',
                'description_en' => 'Cairo\'s renowned marketplace for fashion, garments, textiles, and upholstery.',
            ],
            [
                'slug' => 'al-ghouriya',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'الغورية',
                'name_en' => 'Al-Ghouriya',
                'description_ar' => 'حي تجاري تراثي متخصص في الأقمشة والمنسوجات والملابس التقليدية والمفروشات.',
                'description_en' => 'Historic commercial district specializing in textiles, fabrics, traditional apparel, and home linens.',
            ],
            [
                'slug' => 'souq-el-manasra',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'سوق المناصرة',
                'name_en' => 'Souq El-Manasra',
                'description_ar' => 'سوق متخصص في الأثاث المنزلي والمكتبي والأخشاب ومستلزمات الديكور في قلب القاهرة.',
                'description_en' => 'Dedicated hub for home and office furniture, woodwork, and interior furnishings in central Cairo.',
            ],
            [
                'slug' => 'el-tawfiqia',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'التوفيقية',
                'name_en' => 'El-Tawfiqia',
                'description_ar' => 'المركز الرئيسي في القاهرة لقطع غيار السيارات والإكسسوارات ومعدات الصيانة.',
                'description_en' => 'Cairo\'s primary commercial hub for automotive spare parts, accessories, and workshop equipment.',
            ],
            [
                'slug' => 'azbakeya-book-market',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'سور الأزبكية للكتب',
                'name_en' => 'Azbakeya Book Market',
                'description_ar' => 'أشهر سوق ثقافي في مصر للكتب والمراجع الأكاديمية والروايات والإصدارات النادرة.',
                'description_en' => 'Egypt\'s iconic open-air book market for literature, academic references, and rare editions.',
            ],
            [
                'slug' => 'khan-el-khalili',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'خان الخليلي',
                'name_en' => 'Khan El-Khalili',
                'description_ar' => 'أشهر سوق تراثي وسياحي في القاهرة للحرف اليدوية والنحاسيات والمجوهرات والهدايا التذكارية.',
                'description_en' => 'World-famous historic bazaar in Cairo featuring artisan crafts, brassware, jewelry, and souvenirs.',
            ],
            [
                'slug' => 'fagala',
                'city_id' => $downtownCairo->id,
                'name_ar' => 'الفجالة',
                'name_en' => 'Fagala',
                'description_ar' => 'السوق الأول في مصر للأدوات المكتبية والمدرسية والقرطاسية ومستلزمات الطباعة.',
                'description_en' => 'Egypt\'s leading wholesale and retail district for stationery, school supplies, and printing materials.',
            ],
        ];

        foreach ($markets as $market) {
            Market::firstOrCreate(
                ['slug' => $market['slug']],
                [
                    'public_id' => (string) Str::ulid(),
                    'city_id' => $market['city_id'],
                    'name_ar' => $market['name_ar'],
                    'name_en' => $market['name_en'],
                    'description_ar' => $market['description_ar'],
                    'description_en' => $market['description_en'],
                    'status' => 'active',
                ]
            );
        }
    }
}
