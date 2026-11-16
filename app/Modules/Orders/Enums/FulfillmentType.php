<?php

namespace App\Modules\Orders\Enums;

enum FulfillmentType: string
{
    case CourierDelivery = 'courier_delivery';
    case StorePickup = 'store_pickup';

    public function labelAr(): string
    {
        return match ($this) {
            self::CourierDelivery => 'توصيل لباب المنزل عبر مندوب',
            self::StorePickup => 'استلام مباشر من فرع المحل',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::CourierDelivery => 'Courier Home Delivery',
            self::StorePickup => 'In-Store Counter Pickup',
        };
    }

    public function label(): string
    {
        return app()->getLocale() === 'ar' ? $this->labelAr() : $this->labelEn();
    }
}
