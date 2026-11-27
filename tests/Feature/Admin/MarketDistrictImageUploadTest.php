<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketDistrictImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_upload_district_image_and_it_displays_on_storefront(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();
        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo', 'slug' => 'cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'وسط البلد', 'name_en' => 'Downtown']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('abdel-aziz-banner.png', $pngBytes);

        $response = $this->actingAs($admin)->post('/admin/markets', [
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'city_id' => $city->id,
            'status' => 'active',
            'banner_image' => $file,
        ]);

        $market = Market::where('slug', 'abdel-aziz-street')->firstOrFail();
        $response->assertRedirect('/admin/markets/'.$market->public_id);

        $this->assertNotNull($market->banner_image_key);
        Storage::disk('public')->assertExists($market->banner_image_key);

        $expectedUrl = asset('storage/'.$market->banner_image_key);

        // Verify storefront homepage, districts index, and district show all render the uploaded image
        $this->get('/')->assertStatus(200)->assertSee($expectedUrl);
        $this->get('/districts')->assertStatus(200)->assertSee($expectedUrl);
        $this->get('/districts/abdel-aziz-street')->assertStatus(200)->assertSee($expectedUrl);

        // Admin can also remove the banner image
        $this->actingAs($admin)->put('/admin/markets/'.$market->public_id, [
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'city_id' => $city->id,
            'status' => 'active',
            'remove_banner_image' => '1',
        ])->assertRedirect('/admin/markets/'.$market->public_id);

        $market->refresh();
        $this->assertNull($market->banner_image_key);
    }
}
