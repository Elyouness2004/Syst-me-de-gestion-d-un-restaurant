<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $fillable = ['inventory_date', 'status', 'notes', 'created_by', 'validated_by', 'validated_at'];
    protected function casts(): array { return ['inventory_date' => 'date', 'validated_at' => 'datetime']; }
    public function lines(): HasMany { return $this->hasMany(InventoryLine::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
