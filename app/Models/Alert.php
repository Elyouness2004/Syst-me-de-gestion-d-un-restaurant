<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = ['ingredient_id', 'lot_id', 'type', 'message', 'status', 'resolved_at'];
    protected function casts(): array { return ['resolved_at' => 'datetime']; }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function lot(): BelongsTo { return $this->belongsTo(Lot::class); }
}
