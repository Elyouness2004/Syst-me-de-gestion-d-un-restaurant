<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = ['reference', 'sold_at', 'total', 'source', 'created_by'];
    protected function casts(): array { return ['sold_at' => 'datetime', 'total' => 'decimal:2']; }
    public function lines(): HasMany { return $this->hasMany(SaleLine::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
