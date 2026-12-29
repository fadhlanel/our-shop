<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    protected $fillable = [
        'product_id', 'name', 'conversion_factor', 'is_base',
        'sell_price', 'buy_price', 'barcode', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'float',
            'is_base' => 'boolean',
            'sell_price' => 'decimal:2',
            'buy_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
