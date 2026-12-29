<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = [
        'supplier_id', 'supplier_name', 'user_id', 'invoice_number', 'purchased_at',
        'subtotal', 'discount', 'extra_cost', 'extra_cost_in_stock', 'total',
        'source', 'note', 'receipt_path',
    ];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'extra_cost' => 'decimal:2',
            'extra_cost_in_stock' => 'boolean',
            'total' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
