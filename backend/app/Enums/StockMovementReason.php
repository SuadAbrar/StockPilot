<?php

namespace App\Enums;

enum StockMovementReason: string
{
    case Sale = 'sale';
    case Damage = 'damage';
    case Expiry = 'expiry';
    case InternalUse = 'internal_use';
    case SupplierReturn = 'supplier_return';
    case StockCountCorrection = 'stock_count_correction';
    case RecordingError = 'recording_error';
    case Other = 'other';

    /**
     * @return array<int, string>
     */
    public static function outValues(): array
    {
        return [
            self::Sale->value,
            self::Damage->value,
            self::InternalUse->value,
            self::SupplierReturn->value,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function adjustmentValues(): array
    {
        return [
            self::StockCountCorrection->value,
            self::RecordingError->value,
            self::Other->value,
        ];
    }
}
