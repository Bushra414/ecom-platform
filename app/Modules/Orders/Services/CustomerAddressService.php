<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Orders\Models\CustomerAddress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerAddressService
{
    /**
     * @return Collection<int, CustomerAddress>
     */
    public function listForUser(User $user): Collection
    {
        return CustomerAddress::query()
            ->ownedBy($user)
            ->with(['governorate', 'city'])
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForUser(User $user, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($user, $data): CustomerAddress {
            $hasAny = CustomerAddress::query()->ownedBy($user)->exists();
            $makeDefault = (bool) ($data['is_default'] ?? false) || ! $hasAny;

            if ($makeDefault) {
                CustomerAddress::query()->ownedBy($user)->update(['is_default' => false]);
            }

            $address = CustomerAddress::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'governorate_id' => $data['governorate_id'] ?? null,
                'city_id' => ! empty($data['city_id']) ? $data['city_id'] : null,
                'street_address' => $data['street_address'],
                'building_no' => $data['building_no'] ?? null,
                'floor_no' => $data['floor_no'] ?? null,
                'apartment_no' => $data['apartment_no'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'plus_code' => $data['plus_code'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_default' => $makeDefault,
            ]);

            return $address->load(['governorate', 'city']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForUser(User $user, CustomerAddress $address, array $data): CustomerAddress
    {
        abort_if($address->user_id !== $user->id, 404);

        return DB::transaction(function () use ($user, $address, $data): CustomerAddress {
            $makeDefault = (bool) ($data['is_default'] ?? $address->is_default);

            if ($makeDefault && ! $address->is_default) {
                CustomerAddress::query()
                    ->ownedBy($user)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $address->update([
                'title' => $data['title'],
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'governorate_id' => $data['governorate_id'] ?? null,
                'city_id' => ! empty($data['city_id']) ? $data['city_id'] : null,
                'street_address' => $data['street_address'],
                'building_no' => $data['building_no'] ?? null,
                'floor_no' => $data['floor_no'] ?? null,
                'apartment_no' => $data['apartment_no'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'plus_code' => $data['plus_code'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_default' => $makeDefault,
            ]);

            return $address->fresh(['governorate', 'city']);
        });
    }

    public function setDefaultForUser(User $user, CustomerAddress $address): CustomerAddress
    {
        abort_if($address->user_id !== $user->id, 404);

        return DB::transaction(function () use ($user, $address): CustomerAddress {
            CustomerAddress::query()
                ->ownedBy($user)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);

            $address->update(['is_default' => true]);

            return $address->fresh(['governorate', 'city']);
        });
    }

    public function deleteForUser(User $user, CustomerAddress $address): void
    {
        abort_if($address->user_id !== $user->id, 404);

        DB::transaction(function () use ($user, $address): void {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $replacement = CustomerAddress::query()
                    ->ownedBy($user)
                    ->latest('id')
                    ->first();

                if ($replacement !== null) {
                    $replacement->update(['is_default' => true]);
                }
            }
        });
    }
}
