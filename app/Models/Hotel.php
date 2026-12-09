<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Основний об'єкт предметної області (items у методичці).
 */
class Hotel extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Чернетка',
        self::STATUS_PUBLISHED => 'Опубліковано',
        self::STATUS_ARCHIVED => 'Архів',
    ];

    protected $fillable = [
        'category_id', 'title', 'slug', 'city', 'address', 'stars',
        'short_description', 'description', 'starts_at', 'ends_at',
        'check_in_time', 'check_out_time', 'capacity', 'image_path', 'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'stars' => 'integer',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Hotel $hotel) {
            if (empty($hotel->slug)) {
                $hotel->slug = static::uniqueSlug($hotel->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'hotel';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /* ----------------------------- Зв'язки ----------------------------- */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Автор (адміністратор), який створив готель. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('price_per_night');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function activeBookings(): HasMany
    {
        return $this->hasMany(Booking::class)->where('status', Booking::STATUS_ACTIVE);
    }

    public function images(): HasMany
    {
        return $this->hasMany(HotelImage::class)->orderBy('sort_order');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class)->orderBy('name');
    }

    /* ----------------------------- Scopes ------------------------------ */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /** Актуальні: опубліковані з майбутньою датою початку. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->published()->where('starts_at', '>', now());
    }

    /** Пошук за назвою або містом. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%");
        });
    }

    public function scopeInCategory(Builder $query, ?string $slug): Builder
    {
        if (! $slug) {
            return $query;
        }

        return $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug));
    }

    /** Сезон роботи готелю повністю охоплює період [checkIn; checkOut]. */
    public function scopeOpenDuring(Builder $query, Carbon $checkIn, Carbon $checkOut): Builder
    {
        return $query->whereDate('starts_at', '<=', $checkIn->toDateString())
            ->whereDate('ends_at', '>=', $checkOut->toDateString());
    }

    /* ------------------------- Допоміжні методи ------------------------- */

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function seasonEnded(): bool
    {
        return $this->ends_at->isPast();
    }

    /** Чи приймає готель нові бронювання (опублікований і сезон не завершився). */
    public function acceptsBookings(): bool
    {
        return $this->isPublished() && ! $this->seasonEnded();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function imageUrl(): string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : asset('images/hotel-placeholder.svg');
    }

    /** Найменша ціна за ніч серед типів номерів. */
    public function priceFrom(): ?int
    {
        if (array_key_exists('rooms_min_price_per_night', $this->attributes)) {
            return $this->attributes['rooms_min_price_per_night'] !== null
                ? (int) $this->attributes['rooms_min_price_per_night'] : null;
        }

        return $this->rooms->min('price_per_night');
    }

    /** Перша дата, на яку можна забронювати проживання. */
    public function firstBookableDate(): Carbon
    {
        $today = Carbon::today();

        return $this->starts_at->copy()->startOfDay()->max($today);
    }
}
