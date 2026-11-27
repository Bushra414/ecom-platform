<?php

namespace Database\Seeders;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use Illuminate\Database\Seeder;

class CategorySpecificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'smartphones' => $this->smartphoneSpecs(),
            'laptops-computers' => $this->laptopSpecs(),
            'televisions' => $this->televisionSpecs(),
            'gaming-consoles' => $this->gamingConsoleSpecs(),
            'fashion-clothing' => $this->fashionSpecs(),
        ];

        foreach ($templates as $slug => $specs) {
            $category = Category::where('slug', $slug)->first();
            if (! $category) {
                continue;
            }

            foreach ($specs as $index => $spec) {
                CategoryAttribute::updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'code' => $spec['code'],
                    ],
                    [
                        'name_en' => $spec['name_en'],
                        'name_ar' => $spec['name_ar'],
                        'spec_group_en' => $spec['group_en'],
                        'spec_group_ar' => $spec['group_ar'],
                        'spec_group_order' => $spec['group_order'],
                        'type' => $spec['type'],
                        'unit' => $spec['unit'] ?? null,
                        'is_required' => ($spec['requirement_level'] ?? 'optional') === 'required',
                        'requirement_level' => $spec['requirement_level'] ?? 'optional',
                        'is_filter' => $spec['is_filter'] ?? true,
                        'filter_type' => $spec['filter_type'] ?? 'checkbox',
                        'filter_order' => $index + 1,
                        'is_searchable' => $spec['is_searchable'] ?? true,
                        'is_displayable' => true,
                        'is_merchant_editable' => true,
                        'is_active' => true,
                        'options_json' => $spec['options'] ?? null,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function smartphoneSpecs(): array
    {
        return [
            [
                'code' => 'operating_system',
                'name_en' => 'Operating System',
                'name_ar' => 'نظام التشغيل',
                'group_en' => 'General',
                'group_ar' => 'معلومات عامة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'required',
                'options' => [
                    ['value' => 'Android', 'label_en' => 'Android', 'label_ar' => 'أندرويد'],
                    ['value' => 'iOS', 'label_en' => 'iOS', 'label_ar' => 'iOS'],
                    ['value' => 'HarmonyOS', 'label_en' => 'HarmonyOS', 'label_ar' => 'هارموني'],
                ],
            ],
            [
                'code' => 'sim_type',
                'name_en' => 'SIM Configuration',
                'name_ar' => 'الشرائح',
                'group_en' => 'General',
                'group_ar' => 'معلومات عامة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => 'Dual SIM', 'label_en' => 'Dual SIM', 'label_ar' => 'شريحتين'],
                    ['value' => 'Single SIM + eSIM', 'label_en' => 'Single SIM + eSIM', 'label_ar' => 'شريحة + eSIM'],
                    ['value' => 'Dual eSIM', 'label_en' => 'Dual eSIM', 'label_ar' => 'شريحتين eSIM'],
                ],
            ],
            [
                'code' => 'screen_size',
                'name_en' => 'Display Size',
                'name_ar' => 'حجم الشاشة',
                'group_en' => 'Display',
                'group_ar' => 'الشاشة',
                'group_order' => 2,
                'type' => AttributeInputType::Measurement,
                'unit' => 'inches',
                'requirement_level' => 'required',
            ],
            [
                'code' => 'refresh_rate',
                'name_en' => 'Refresh Rate',
                'name_ar' => 'معدل التحديث',
                'group_en' => 'Display',
                'group_ar' => 'الشاشة',
                'group_order' => 2,
                'type' => AttributeInputType::Select,
                'unit' => 'Hz',
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => '60 Hz', 'label_en' => '60 Hz', 'label_ar' => '60 هرتز'],
                    ['value' => '90 Hz', 'label_en' => '90 Hz', 'label_ar' => '90 هرتز'],
                    ['value' => '120 Hz', 'label_en' => '120 Hz', 'label_ar' => '120 هرتز'],
                    ['value' => '144 Hz', 'label_en' => '144 Hz', 'label_ar' => '144 هرتز'],
                ],
            ],
            [
                'code' => 'processor',
                'name_en' => 'Processor / Chipset',
                'name_ar' => 'المعالج',
                'group_en' => 'Performance & Storage',
                'group_ar' => 'الأداء والتخزين',
                'group_order' => 3,
                'type' => AttributeInputType::Text,
                'requirement_level' => 'recommended',
                'is_filter' => false,
            ],
            [
                'code' => 'ram',
                'name_en' => 'RAM',
                'name_ar' => 'الذاكرة العشوائية (RAM)',
                'group_en' => 'Performance & Storage',
                'group_ar' => 'الأداء والتخزين',
                'group_order' => 3,
                'type' => AttributeInputType::Select,
                'unit' => 'GB',
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '4 GB', 'label_en' => '4 GB', 'label_ar' => '4 جيجابايت'],
                    ['value' => '6 GB', 'label_en' => '6 GB', 'label_ar' => '6 جيجابايت'],
                    ['value' => '8 GB', 'label_en' => '8 GB', 'label_ar' => '8 جيجابايت'],
                    ['value' => '12 GB', 'label_en' => '12 GB', 'label_ar' => '12 جيجابايت'],
                    ['value' => '16 GB', 'label_en' => '16 GB', 'label_ar' => '16 جيجابايت'],
                ],
            ],
            [
                'code' => 'storage',
                'name_en' => 'Internal Storage',
                'name_ar' => 'مساحة التخزين',
                'group_en' => 'Performance & Storage',
                'group_ar' => 'الأداء والتخزين',
                'group_order' => 3,
                'type' => AttributeInputType::Select,
                'unit' => 'GB',
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '64 GB', 'label_en' => '64 GB', 'label_ar' => '64 جيجابايت'],
                    ['value' => '128 GB', 'label_en' => '128 GB', 'label_ar' => '128 جيجابايت'],
                    ['value' => '256 GB', 'label_en' => '256 GB', 'label_ar' => '256 جيجابايت'],
                    ['value' => '512 GB', 'label_en' => '512 GB', 'label_ar' => '512 جيجابايت'],
                    ['value' => '1 TB', 'label_en' => '1 TB', 'label_ar' => '1 تيرابايت'],
                ],
            ],
            [
                'code' => 'rear_camera',
                'name_en' => 'Rear Camera',
                'name_ar' => 'الكاميرا الخلفية',
                'group_en' => 'Camera',
                'group_ar' => 'الكاميرا',
                'group_order' => 4,
                'type' => AttributeInputType::Text,
                'unit' => 'MP',
                'requirement_level' => 'recommended',
                'is_filter' => false,
            ],
            [
                'code' => 'front_camera',
                'name_en' => 'Front Camera',
                'name_ar' => 'الكاميرا الأمامية',
                'group_en' => 'Camera',
                'group_ar' => 'الكاميرا',
                'group_order' => 4,
                'type' => AttributeInputType::Text,
                'unit' => 'MP',
                'requirement_level' => 'optional',
                'is_filter' => false,
            ],
            [
                'code' => 'battery_capacity',
                'name_en' => 'Battery Capacity',
                'name_ar' => 'سعة البطارية',
                'group_en' => 'Battery & Connectivity',
                'group_ar' => 'البطارية والاتصال',
                'group_order' => 5,
                'type' => AttributeInputType::Measurement,
                'unit' => 'mAh',
                'requirement_level' => 'recommended',
            ],
            [
                'code' => 'network_connectivity',
                'name_en' => 'Network Connectivity',
                'name_ar' => 'الشبكة والاتصال',
                'group_en' => 'Battery & Connectivity',
                'group_ar' => 'البطارية والاتصال',
                'group_order' => 5,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '5G', 'label_en' => '5G', 'label_ar' => '5G'],
                    ['value' => '4G LTE', 'label_en' => '4G LTE', 'label_ar' => '4G LTE'],
                ],
            ],
            [
                'code' => 'weight_g',
                'name_en' => 'Weight',
                'name_ar' => 'الوزن',
                'group_en' => 'Dimensions & Weight',
                'group_ar' => 'الأبعاد والوزن',
                'group_order' => 6,
                'type' => AttributeInputType::Measurement,
                'unit' => 'g',
                'requirement_level' => 'optional',
                'is_filter' => false,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function laptopSpecs(): array
    {
        return [
            [
                'code' => 'processor',
                'name_en' => 'Processor & Generation',
                'name_ar' => 'المعالج والجيل',
                'group_en' => 'Processor & Memory',
                'group_ar' => 'المعالج والذاكرة',
                'group_order' => 1,
                'type' => AttributeInputType::Text,
                'requirement_level' => 'required',
            ],
            [
                'code' => 'ram',
                'name_en' => 'RAM Size',
                'name_ar' => 'الذاكرة العشوائية',
                'group_en' => 'Processor & Memory',
                'group_ar' => 'المعالج والذاكرة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'unit' => 'GB',
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '8 GB', 'label_en' => '8 GB', 'label_ar' => '8 جيجابايت'],
                    ['value' => '16 GB', 'label_en' => '16 GB', 'label_ar' => '16 جيجابايت'],
                    ['value' => '32 GB', 'label_en' => '32 GB', 'label_ar' => '32 جيجابايت'],
                    ['value' => '64 GB', 'label_en' => '64 GB', 'label_ar' => '64 جيجابايت'],
                ],
            ],
            [
                'code' => 'ram_upgradeable',
                'name_en' => 'RAM Upgradeable',
                'name_ar' => 'قابلية ترقية الرام',
                'group_en' => 'Processor & Memory',
                'group_ar' => 'المعالج والذاكرة',
                'group_order' => 1,
                'type' => AttributeInputType::Boolean,
                'requirement_level' => 'optional',
            ],
            [
                'code' => 'storage_type',
                'name_en' => 'Storage Type',
                'name_ar' => 'نوع التخزين',
                'group_en' => 'Processor & Memory',
                'group_ar' => 'المعالج والذاكرة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => 'NVMe SSD', 'label_en' => 'NVMe SSD', 'label_ar' => 'NVMe SSD'],
                    ['value' => 'SATA SSD', 'label_en' => 'SATA SSD', 'label_ar' => 'SATA SSD'],
                    ['value' => 'HDD', 'label_en' => 'HDD', 'label_ar' => 'HDD'],
                ],
            ],
            [
                'code' => 'storage',
                'name_en' => 'Storage Capacity',
                'name_ar' => 'سعة التخزين',
                'group_en' => 'Processor & Memory',
                'group_ar' => 'المعالج والذاكرة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'unit' => 'GB',
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '256 GB', 'label_en' => '256 GB', 'label_ar' => '256 جيجابايت'],
                    ['value' => '512 GB', 'label_en' => '512 GB', 'label_ar' => '512 جيجابايت'],
                    ['value' => '1 TB', 'label_en' => '1 TB', 'label_ar' => '1 تيرابايت'],
                    ['value' => '2 TB', 'label_en' => '2 TB', 'label_ar' => '2 تيرابايت'],
                ],
            ],
            [
                'code' => 'graphics_card',
                'name_en' => 'Graphics Card',
                'name_ar' => 'كرت الشاشة',
                'group_en' => 'Graphics & Display',
                'group_ar' => 'الرسوميات والشاشة',
                'group_order' => 2,
                'type' => AttributeInputType::Text,
                'requirement_level' => 'recommended',
            ],
            [
                'code' => 'screen_size',
                'name_en' => 'Display Size',
                'name_ar' => 'حجم الشاشة',
                'group_en' => 'Graphics & Display',
                'group_ar' => 'الرسوميات والشاشة',
                'group_order' => 2,
                'type' => AttributeInputType::Measurement,
                'unit' => 'inches',
                'requirement_level' => 'required',
            ],
            [
                'code' => 'operating_system',
                'name_en' => 'Operating System',
                'name_ar' => 'نظام التشغيل',
                'group_en' => 'General & Connectivity',
                'group_ar' => 'عام والاتصال',
                'group_order' => 3,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => 'Windows 11', 'label_en' => 'Windows 11', 'label_ar' => 'ويندوز 11'],
                    ['value' => 'macOS', 'label_en' => 'macOS', 'label_ar' => 'ماك'],
                    ['value' => 'FreeDOS', 'label_en' => 'FreeDOS / No OS', 'label_ar' => 'بدون نظام'],
                ],
            ],
            [
                'code' => 'weight_kg',
                'name_en' => 'Weight',
                'name_ar' => 'الوزن',
                'group_en' => 'General & Connectivity',
                'group_ar' => 'عام والاتصال',
                'group_order' => 3,
                'type' => AttributeInputType::Measurement,
                'unit' => 'KG',
                'requirement_level' => 'optional',
                'is_filter' => false,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function televisionSpecs(): array
    {
        return [
            [
                'code' => 'screen_size',
                'name_en' => 'Screen Size',
                'name_ar' => 'حجم الشاشة',
                'group_en' => 'Display',
                'group_ar' => 'الشاشة',
                'group_order' => 1,
                'type' => AttributeInputType::Measurement,
                'unit' => 'inches',
                'requirement_level' => 'required',
            ],
            [
                'code' => 'display_type',
                'name_en' => 'Display Technology',
                'name_ar' => 'تقنية العرض',
                'group_en' => 'Display',
                'group_ar' => 'الشاشة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'required',
                'options' => [
                    ['value' => 'LED', 'label_en' => 'LED', 'label_ar' => 'LED'],
                    ['value' => 'QLED', 'label_en' => 'QLED', 'label_ar' => 'QLED'],
                    ['value' => 'OLED', 'label_en' => 'OLED', 'label_ar' => 'OLED'],
                    ['value' => 'NanoCell', 'label_en' => 'NanoCell', 'label_ar' => 'نانو سيل'],
                ],
            ],
            [
                'code' => 'resolution',
                'name_en' => 'Resolution',
                'name_ar' => 'الدقة',
                'group_en' => 'Display',
                'group_ar' => 'الشاشة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '4K Ultra HD', 'label_en' => '4K Ultra HD', 'label_ar' => '4K فائقة الوضوح'],
                    ['value' => 'Full HD (1080p)', 'label_en' => 'Full HD (1080p)', 'label_ar' => 'Full HD'],
                    ['value' => '8K Ultra HD', 'label_en' => '8K Ultra HD', 'label_ar' => '8K'],
                ],
            ],
            [
                'code' => 'refresh_rate',
                'name_en' => 'Refresh Rate',
                'name_ar' => 'معدل التحديث',
                'group_en' => 'Display',
                'group_ar' => 'الشاشة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'unit' => 'Hz',
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => '60 Hz', 'label_en' => '60 Hz', 'label_ar' => '60 هرتز'],
                    ['value' => '120 Hz', 'label_en' => '120 Hz', 'label_ar' => '120 هرتز'],
                ],
            ],
            [
                'code' => 'smart_os',
                'name_en' => 'Smart TV OS',
                'name_ar' => 'نظام التشغيل الذكي',
                'group_en' => 'Smart Features & Audio',
                'group_ar' => 'المزايا الذكية والصوت',
                'group_order' => 2,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => 'webOS', 'label_en' => 'webOS', 'label_ar' => 'webOS'],
                    ['value' => 'Google TV', 'label_en' => 'Google TV / Android TV', 'label_ar' => 'Google TV'],
                    ['value' => 'Tizen', 'label_en' => 'Tizen', 'label_ar' => 'Tizen'],
                ],
            ],
            [
                'code' => 'hdmi_ports',
                'name_en' => 'HDMI Ports',
                'name_ar' => 'منافذ HDMI',
                'group_en' => 'Connectivity & Ports',
                'group_ar' => 'المنافذ والاتصال',
                'group_order' => 3,
                'type' => AttributeInputType::Number,
                'requirement_level' => 'recommended',
            ],
            [
                'code' => 'usb_ports',
                'name_en' => 'USB Ports',
                'name_ar' => 'منافذ USB',
                'group_en' => 'Connectivity & Ports',
                'group_ar' => 'المنافذ والاتصال',
                'group_order' => 3,
                'type' => AttributeInputType::Number,
                'requirement_level' => 'optional',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function gamingConsoleSpecs(): array
    {
        return [
            [
                'code' => 'console_platform',
                'name_en' => 'Console Platform',
                'name_ar' => 'المنصة',
                'group_en' => 'General',
                'group_ar' => 'معلومات عامة',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'required',
                'options' => [
                    ['value' => 'PlayStation 5', 'label_en' => 'PlayStation 5', 'label_ar' => 'بلايستيشن 5'],
                    ['value' => 'Xbox Series X/S', 'label_en' => 'Xbox Series X/S', 'label_ar' => 'إكس بوكس'],
                    ['value' => 'Nintendo Switch', 'label_en' => 'Nintendo Switch', 'label_ar' => 'نينتندو سويتش'],
                ],
            ],
            [
                'code' => 'storage',
                'name_en' => 'Internal Storage',
                'name_ar' => 'سعة التخزين',
                'group_en' => 'Hardware',
                'group_ar' => 'العتاد والأداء',
                'group_order' => 2,
                'type' => AttributeInputType::Select,
                'unit' => 'TB',
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '512 GB', 'label_en' => '512 GB', 'label_ar' => '512 جيجابايت'],
                    ['value' => '1 TB', 'label_en' => '1 TB', 'label_ar' => '1 تيرابايت'],
                    ['value' => '2 TB', 'label_en' => '2 TB', 'label_ar' => '2 تيرابايت'],
                ],
            ],
            [
                'code' => 'connection_type',
                'name_en' => 'Connectivity',
                'name_ar' => 'الاتصال',
                'group_en' => 'Hardware',
                'group_ar' => 'العتاد والأداء',
                'group_order' => 2,
                'type' => AttributeInputType::Text,
                'requirement_level' => 'recommended',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fashionSpecs(): array
    {
        return [
            [
                'code' => 'material',
                'name_en' => 'Material / Fabric',
                'name_ar' => 'الخامة',
                'group_en' => 'Material & Fit',
                'group_ar' => 'الخامة والمقاس',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'required',
                'options' => [
                    ['value' => '100% Cotton', 'label_en' => '100% Cotton', 'label_ar' => 'قطن 100%'],
                    ['value' => 'Cotton Blend', 'label_en' => 'Cotton Blend', 'label_ar' => 'خليط قطن'],
                    ['value' => 'Polyester', 'label_en' => 'Polyester', 'label_ar' => 'بوليستر'],
                    ['value' => 'Linen', 'label_en' => 'Linen', 'label_ar' => 'كتان'],
                ],
            ],
            [
                'code' => 'fit_type',
                'name_en' => 'Fit',
                'name_ar' => 'القصة',
                'group_en' => 'Material & Fit',
                'group_ar' => 'الخامة والمقاس',
                'group_order' => 1,
                'type' => AttributeInputType::Select,
                'requirement_level' => 'recommended',
                'options' => [
                    ['value' => 'Regular Fit', 'label_en' => 'Regular Fit', 'label_ar' => 'قصة عادية'],
                    ['value' => 'Relaxed Fit', 'label_en' => 'Relaxed Fit', 'label_ar' => 'قصة مريحة'],
                    ['value' => 'Slim Fit', 'label_en' => 'Slim Fit', 'label_ar' => 'قصة ضيقة'],
                ],
            ],
            [
                'code' => 'care_instructions',
                'name_en' => 'Care Instructions',
                'name_ar' => 'تعليمات الغسيل والعناية',
                'group_en' => 'Care & Origin',
                'group_ar' => 'العناية والمنشأ',
                'group_order' => 2,
                'type' => AttributeInputType::Text,
                'requirement_level' => 'optional',
                'is_filter' => false,
            ],
            [
                'code' => 'country_of_origin',
                'name_en' => 'Country of Origin',
                'name_ar' => 'بلد المنشأ',
                'group_en' => 'Care & Origin',
                'group_ar' => 'العناية والمنشأ',
                'group_order' => 2,
                'type' => AttributeInputType::Text,
                'requirement_level' => 'optional',
            ],
        ];
    }
}
