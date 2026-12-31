<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    public const DEFAULT_NAME = 'Toko Sembako Berkah Jaya';
    public const DEFAULT_FOOTER = 'Thermal 58mm — Terima kasih sudah berbelanja';

    protected $fillable = ['name', 'address_contact', 'receipt_footer', 'logo_path', 'qris_path', 'bank_details'];

    protected $casts = [
        'bank_details' => 'array',
    ];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'name' => self::DEFAULT_NAME,
            'address_contact' => null,
            'receipt_footer' => self::DEFAULT_FOOTER,
        ]);
    }

    public function brand(): string
    {
        $brand = trim((string) $this->name);
        foreach (['Toko Sembako ', 'Sembako ', 'Toko '] as $prefix) {
            if (stripos($brand, $prefix) === 0 && strlen($brand) > strlen($prefix)) {
                return trim(substr($brand, strlen($prefix)));
            }
        }

        return $brand !== '' ? $brand : 'SembakoPOS';
    }
}
