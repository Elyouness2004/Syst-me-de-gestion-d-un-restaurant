<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = ['name', 'sku', 'unit', 'quantity', 'minimum_quantity', 'average_unit_cost', 'expiration_date', 'is_active'];
    protected function casts(): array { return ['quantity' => 'decimal:3', 'minimum_quantity' => 'decimal:3', 'average_unit_cost' => 'decimal:2', 'expiration_date' => 'date', 'is_active' => 'boolean']; }
    public function lots(): HasMany { return $this->hasMany(Lot::class); }
    public function alerts(): HasMany { return $this->hasMany(Alert::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function incidents(): HasMany { return $this->hasMany(Incident::class); }
    public function inventoryLines(): HasMany { return $this->hasMany(InventoryLine::class); }
    public function recipes(): BelongsToMany { return $this->belongsToMany(Recipe::class)->withPivot('quantity')->withTimestamps(); }
    public function getIsLowAttribute(): bool { return (float) $this->quantity <= (float) $this->minimum_quantity; }

    public function hasDeletionDependencies(): bool
    {
        if ((float) $this->quantity > 0) return true;

        foreach (['lots', 'movements', 'recipes', 'incidents', 'inventoryLines'] as $relation) {
            if ($this->getAttribute($relation.'_exists') ?? $this->{$relation}()->exists()) return true;
        }

        return false;
    }
}
