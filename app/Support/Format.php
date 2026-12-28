<?php

namespace App\Support;

class Format
{
    public static function rupiah(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) ($value ?? 0), 0, ',', '.');
    }

    public static function roleLabel(?string $name): string
    {
        return match (strtolower((string) $name)) {
            'owner' => 'Owner',
            'admin' => 'Admin',
            'cashier' => 'Kasir',
            default => $name ? ucfirst($name) : '-',
        };
    }

    public static function paymentLabel(?string $method): string
    {
        return match ($method) {
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            default => 'Tunai',
        };
    }

    public static function stockStatus(int $stock, int $minimumStock): string
    {
        if ($stock <= 0) {
            return 'Habis';
        }

        return $stock <= $minimumStock ? 'Menipis' : 'Aman';
    }
}
