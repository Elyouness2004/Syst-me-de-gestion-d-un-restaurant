<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Recipe extends Model
{
    protected $fillable = ['dish_id', 'instructions', 'preparation_minutes'];
    public function dish(): BelongsTo { return $this->belongsTo(Dish::class); }
    public function ingredients(): BelongsToMany { return $this->belongsToMany(Ingredient::class)->withPivot('quantity')->withTimestamps(); }
}
