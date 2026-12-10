<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    protected $fillable = ['ingredient_id', 'type', 'quantity', 'reason', 'occurred_at', 'created_by'];
    protected function casts(): array { return ['quantity' => 'decimal:3', 'occurred_at' => 'datetime']; }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
