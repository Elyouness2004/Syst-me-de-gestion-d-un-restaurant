<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLine extends Model
{
    protected $fillable = ['inventory_id', 'ingredient_id', 'theoretical_quantity', 'physical_quantity', 'difference'];
    protected function casts(): array { return ['theoretical_quantity' => 'decimal:3', 'physical_quantity' => 'decimal:3', 'difference' => 'decimal:3']; }
    public function inventory(): BelongsTo { return $this->belongsTo(Inventory::class); }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
}
