<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'sku', 'barcode', 'name', 'unit', 'stock_mode',
        'weight_per_piece', 'buy_price', 'avg_cost', 'sell_price', 'stock',
        'minimum_stock', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weight_per_piece' => 'float',
            'buy_price' => 'decimal:2',
            'avg_cost' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'stock' => 'integer',
            'minimum_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Product $product) {
            if ($product->units()->exists()) {
                return;
            }

            $product->units()->create([
                'name' => $product->unit,
                'conversion_factor' => 1,
                'is_base' => true,
                'sell_price' => $product->sell_price,
                'buy_price' => $product->buy_price,
                'barcode' => $product->barcode,
                'is_active' => true,
            ]);

            if ((float) $product->avg_cost <= 0 && (float) $product->buy_price > 0) {
                $product->forceFill(['avg_cost' => $product->buy_price])->saveQuietly();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class)->orderByDesc('is_base')->orderBy('conversion_factor');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function baseUnit(): ?ProductUnit
    {
        return $this->relationLoaded('units')
            ? $this->units->firstWhere('is_base', true) ?? $this->units->first()
            : $this->units()->where('is_base', true)->first() ?? $this->units()->first();
    }

    public function isWeightBased(): bool
    {
        return $this->stock_mode === 'weight';
    }
}
