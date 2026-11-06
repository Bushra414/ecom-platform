<?php

namespace App\Modules\Orders\Enums;

enum LedgerEntryType: string
{
    case OrderCredit = 'order_credit';
    case CommissionObligation = 'commission_obligation';
    case CommissionReversal = 'commission_reversal';
    case RefundDebit = 'refund_debit';
    case SettlementPayout = 'settlement_payout';
    case SettlementCodCollection = 'settlement_cod_collection';
    case Adjustment = 'adjustment';

    public function labelAr(): string
    {
        return match ($this) {
            self::OrderCredit => 'استحقاق مبيعات إلكترونية',
            self::CommissionObligation => 'عمولة مستحقة للمنصة (دفع عند الاستلام)',
            self::CommissionReversal => 'إلغاء/عكس عمولة منصة',
            self::RefundDebit => 'خصم مرتجع للعميل',
            self::SettlementPayout => 'تحويل تسوية أرباح للمتجر',
            self::SettlementCodCollection => 'سداد عمولة دفع عند الاستلام',
            self::Adjustment => 'تسوية مالية إدارية',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::OrderCredit => 'Online Order Net Credit',
            self::CommissionObligation => 'Platform Commission Due (COD)',
            self::CommissionReversal => 'Commission Reversal',
            self::RefundDebit => 'Customer Refund Debit',
            self::SettlementPayout => 'Settlement Payout to Merchant',
            self::SettlementCodCollection => 'COD Commission Collection',
            self::Adjustment => 'Administrative Adjustment',
        };
    }
}
