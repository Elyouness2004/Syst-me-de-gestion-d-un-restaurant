<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lot extends Model
{
    protected $fillable = ['ingredient_id', 'reference', 'initial_quantity', 'remaining_quantity', 'unit_cost', 'received_at', 'expires_at', 'created_by'];
    protected function casts(): array { return ['initial_quantity' => 'decimal:3', 'remaining_quantity' => 'decimal:3', 'unit_cost' => 'decimal:2', 'received_at' => 'date', 'expires_at' => 'date']; }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
