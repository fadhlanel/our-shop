<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Sale extends Model { protected $fillable = ['user_id','invoice_number','subtotal','discount','total','paid','change','payment_method']; protected function casts(): array { return ['subtotal'=>'decimal:2','discount'=>'decimal:2','total'=>'decimal:2','paid'=>'decimal:2','change'=>'decimal:2']; } public function items(): HasMany { return $this->hasMany(SaleItem::class); } }
