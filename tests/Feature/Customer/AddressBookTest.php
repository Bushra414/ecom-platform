<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);

        $this->customer = User::factory()->create(['phone' => '+201012345678']);
        $this->customer->assignRole('customer');
    }

    public function test_customer_can_create_update_set_default_and_delete_addresses(): void
    {
        $governorate = Governorate::query()->with('cities')->firstOrFail();
        $city = $governorate->cities->firstOrFail();

        $this->actingAs($this->customer)
            ->get(route('customer.addresses.index'))
            ->assertOk();

        // Create first address (automatically becomes default when is_default is true)
        $this->actingAs($this->customer)
            ->post(route('customer.addresses.store'), [
                'title' => 'Home',
                'recipient_name' => 'Ahmed Ali',
                'phone' => '01012345678',
                'governorate_id' => $governorate->id,
                'city_id' => $city->id,
                'street_address' => '15 El Tahrir St',
                'building_no' => '15',
                'floor_no' => '3',
                'apartment_no' => '6',
                'plus_code' => '8G4P2QC9+XX',
                'latitude' => 30.0444,
                'longitude' => 31.2357,
                'is_default' => '1',
            ])
            ->assertRedirect();

        $firstAddress = CustomerAddress::query()->where('user_id', $this->customer->id)->firstOrFail();
        $this->assertTrue($firstAddress->is_default);
        $this->assertSame('8G4P2QC9+XX', $firstAddress->plus_code);
        $this->assertEqualsWithDelta(30.0444, $firstAddress->latitude, 0.0001);

        // Create second address as default -> swaps default cleanly
        $this->actingAs($this->customer)
            ->post(route('customer.addresses.store'), [
                'title' => 'Office',
                'recipient_name' => 'Ahmed Office',
                'phone' => '01122334455',
                'governorate_id' => $governorate->id,
                'city_id' => $city->id,
                'street_address' => '99 Nasr City Rd',
                'is_default' => '1',
            ])
            ->assertRedirect();

        $secondAddress = CustomerAddress::query()
            ->where('user_id', $this->customer->id)
            ->where('title', 'Office')
            ->firstOrFail();

        $this->assertTrue($secondAddress->fresh()->is_default);
        $this->assertFalse($firstAddress->fresh()->is_default);

        // Update first address and switch default back
        $this->actingAs($this->customer)
            ->patch(route('customer.addresses.update', $firstAddress->id), [
                'title' => 'Family Home',
                'recipient_name' => 'Ahmed Ali Updated',
                'phone' => '01099887766',
                'governorate_id' => $governorate->id,
                'city_id' => $city->id,
                'street_address' => '22 Dokki Square',
                'plus_code' => '8G4P3RD8+YY',
            ])
            ->assertRedirect();

        $this->assertSame('Family Home', $firstAddress->fresh()->title);
        $this->assertSame('8G4P3RD8+YY', $firstAddress->fresh()->plus_code);

        $this->actingAs($this->customer)
            ->patch(route('customer.addresses.default', $firstAddress->id))
            ->assertRedirect();

        $this->assertTrue($firstAddress->fresh()->is_default);
        $this->assertFalse($secondAddress->fresh()->is_default);

        // Delete default address promotes remaining address cleanly
        $this->actingAs($this->customer)
            ->delete(route('customer.addresses.destroy', $firstAddress->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('customer_addresses', ['id' => $firstAddress->id]);
        $this->assertTrue($secondAddress->fresh()->is_default);
    }

    public function test_address_rejects_city_belonging_to_different_governorate(): void
    {
        $govs = Governorate::query()->with('cities')->get();
        $firstGov = $govs[0];
        $secondGov = $govs[1] ?? null;

        if ($secondGov === null || $secondGov->cities->isEmpty()) {
            $otherCity = City::create([
                'governorate_id' => $secondGov?->id ?? $firstGov->id,
                'name_ar' => 'مدينة اختبار',
                'name_en' => 'Test City',
                'slug' => 'test-city-isolated',
                'is_active' => true,
            ]);
            if ($secondGov === null) {
                $secondGov = Governorate::create([
                    'name_ar' => 'محافظة ثانية',
                    'name_en' => 'Second Gov',
                    'slug' => 'second-gov-isolated',
                    'is_active' => true,
                ]);
                $otherCity->update(['governorate_id' => $secondGov->id]);
            }
        } else {
            $otherCity = $secondGov->cities->first();
        }

        $this->actingAs($this->customer)
            ->post(route('customer.addresses.store'), [
                'title' => 'Home',
                'recipient_name' => 'Ahmed Ali',
                'phone' => '01012345678',
                'governorate_id' => $firstGov->id,
                'city_id' => $otherCity->id,
                'street_address' => '10 Main St',
            ])
            ->assertSessionHasErrors('city_id');
    }

    public function test_customer_cannot_modify_or_delete_another_customers_address(): void
    {
        $governorate = Governorate::query()->firstOrFail();
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        $otherAddress = CustomerAddress::create([
            'user_id' => $otherCustomer->id,
            'title' => 'Private',
            'recipient_name' => 'Other User',
            'phone' => '01234567890',
            'governorate_id' => $governorate->id,
            'street_address' => '1 Secret St',
            'is_default' => true,
        ]);

        $this->actingAs($this->customer)
            ->patch(route('customer.addresses.default', $otherAddress->id))
            ->assertNotFound();

        $this->actingAs($this->customer)
            ->delete(route('customer.addresses.destroy', $otherAddress->id))
            ->assertNotFound();

        $this->assertDatabaseHas('customer_addresses', ['id' => $otherAddress->id]);
    }

    public function test_governorate_cities_endpoint_returns_scoped_cities(): void
    {
        $governorate = Governorate::query()->with('cities')->firstOrFail();

        $response = $this->actingAs($this->customer)
            ->getJson(route('customer.governorates.cities', $governorate));

        $response->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'name_ar', 'name_en']]]);
    }

    public function test_api_address_can_be_created_with_google_maps_coordinates_without_governorate(): void
    {
        $response = $this->actingAs($this->customer, 'sanctum')
            ->postJson('/api/v1/customer/addresses', [
                'title' => 'Map Pin',
                'recipient_name' => 'Ahmed Ali',
                'phone' => '01012345678',
                'street_address' => 'Tahrir Square, Cairo',
                'latitude' => 30.0444,
                'longitude' => 31.2357,
                'is_default' => true,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Map Pin')
            ->assertJsonPath('data.latitude', 30.0444)
            ->assertJsonPath('data.longitude', 31.2357)
            ->assertJsonPath('data.is_default', true);

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $this->customer->id,
            'title' => 'Map Pin',
            'governorate_id' => null,
        ]);
    }
}
