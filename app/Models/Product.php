<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Product extends Model { protected $fillable = ['category_id','sku','name','unit','buy_price','sell_price','stock','minimum_stock','is_active']; protected function casts(): array { return ['buy_price'=>'decimal:2','sell_price'=>'decimal:2','is_active'=>'boolean']; } public function category(): BelongsTo { return $this->belongsTo(Category::class); } }
