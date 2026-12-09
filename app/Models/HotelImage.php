<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class HotelImage extends Model
{
    protected $fillable = ['path', 'sort_order'];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
