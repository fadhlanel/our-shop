<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'purchase_id', 'product_id', 'product_unit_id', 'unit_name',
        'quantity', 'conversion_factor', 'base_quantity', 'rack_count', 'piece_count',
        'avg_piece_weight', 'buy_price', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'buy_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'conversion_factor' => 'float',
            'base_quantity' => 'integer',
            'quantity' => 'float',
            'rack_count' => 'integer',
            'piece_count' => 'integer',
            'avg_piece_weight' => 'float',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}
