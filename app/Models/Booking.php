<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Заявка (applications у методичці) — бронювання номера в готелі.
 */
class Booking extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'room_id', 'check_in', 'check_out', 'guests', 'nights',
        'price_per_night', 'total_price', 'status', 'comment', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'cancelled_at' => 'datetime',
            'guests' => 'integer',
            'nights' => 'integer',
            'price_per_night' => 'integer',
            'total_price' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /* ----------------------------- Scopes ------------------------------ */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Бронювання, період яких перетинається з [checkIn; checkOut).
     * Дата виїзду не займає ніч, тому інтервали напіввідкриті.
     */
    public function scopeOverlapping(Builder $query, Carbon $checkIn, Carbon $checkOut): Builder
    {
        return $query->whereDate('check_in', '<', $checkOut->toDateString())
            ->whereDate('check_out', '>', $checkIn->toDateString());
    }

    /* ------------------------- Допоміжні методи ------------------------- */

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /** Активне бронювання, дата виїзду якого вже минула. */
    public function isCompleted(): bool
    {
        return $this->isActive() && $this->check_out->lt(Carbon::today());
    }

    /** Активне бронювання, що ще не завершилося (займає місце в готелі). */
    public function isCurrent(): bool
    {
        return $this->isActive() && ! $this->isCompleted();
    }

    /** Скасувати можна лише активне бронювання до дати заїзду включно. */
    public function canBeCancelled(): bool
    {
        return $this->isActive() && $this->check_in->gte(Carbon::today());
    }

    /** Відображуваний статус: Активне / Проживання триває / Завершене / Скасоване. */
    public function displayStatus(): string
    {
        if ($this->isCancelled()) {
            return 'cancelled';
        }
        if ($this->isCompleted()) {
            return 'completed';
        }
        if ($this->check_in->lte(Carbon::today())) {
            return 'in_progress';
        }

        return 'active';
    }

    public function statusLabel(): string
    {
        return [
            'active' => 'Активне',
            'in_progress' => 'Проживання триває',
            'completed' => 'Завершене',
            'cancelled' => 'Скасоване',
        ][$this->displayStatus()];
    }

    public function code(): string
    {
        return 'BK-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
