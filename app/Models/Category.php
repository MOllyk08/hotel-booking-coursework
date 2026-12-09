<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description'];

    /** Категорія містить готелі (categories 1 — ∞ hotels). */
    public function hotels(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }
}
