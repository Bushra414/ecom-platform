<?php

namespace App\Modules\Orders\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case CashInStore = 'cash_in_store';

    public function labelAr(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'الدفع نقداً عند الاستلام (COD)',
            self::CashInStore => 'الدفع نقداً عند الاستلام من فرع المحل',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Cash on Delivery (COD)',
            self::CashInStore => 'Cash at Store Counter',
        };
    }

    public function label(): string
    {
        return app()->getLocale() === 'ar' ? $this->labelAr() : $this->labelEn();
    }

    /**
     * Check whether this payment method is valid for the selected fulfillment types.
     *
     * @param  array<int, FulfillmentType>  $fulfillmentTypes
     */
    public function supportsFulfillments(array $fulfillmentTypes): bool
    {
        if ($this === self::CashOnDelivery) {
            return true;
        }

        if (empty($fulfillmentTypes)) {
            return false;
        }

        foreach ($fulfillmentTypes as $type) {
            if ($type !== FulfillmentType::StorePickup) {
                return false;
            }
        }

        return true;
    }
}
