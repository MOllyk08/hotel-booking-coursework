<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Тип номера готелю (Standard, Deluxe тощо) з кількістю фізичних номерів.
 */
class Room extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'max_guests', 'price_per_night', 'quantity'];

    protected function casts(): array
    {
        return [
            'max_guests' => 'integer',
            'price_per_night' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
