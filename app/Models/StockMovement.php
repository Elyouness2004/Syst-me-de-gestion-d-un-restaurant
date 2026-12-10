<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    protected $fillable = ['ingredient_id', 'type', 'direction', 'quantity', 'quantity_before', 'quantity_after', 'reason', 'source_type', 'source_id', 'created_by'];
    protected function casts(): array { return ['quantity' => 'decimal:3', 'quantity_before' => 'decimal:3', 'quantity_after' => 'decimal:3']; }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function source(): MorphTo { return $this->morphTo(); }
}
