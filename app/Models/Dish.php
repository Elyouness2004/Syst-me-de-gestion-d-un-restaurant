<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dish extends Model
{
    protected $fillable = ['name', 'price', 'description', 'is_active'];
    protected function casts(): array { return ['price' => 'decimal:2', 'is_active' => 'boolean']; }
    public function recipe(): HasOne { return $this->hasOne(Recipe::class); }
}
