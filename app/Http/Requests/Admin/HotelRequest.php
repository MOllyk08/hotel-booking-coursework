<?php

namespace App\Http\Requests\Admin;

use App\Models\Hotel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Спільні правила валідації форми готелю (створення та редагування).
 * Єдині правила методички: назва 5–150, опис 20–5000, категорія існує,
 * дата завершення пізніше дати початку, місткість 1–10000,
 * зображення JPEG/PNG/WebP до 2 МБ.
 */
abstract class HotelRequest extends FormRequest
{
    public const IMAGE_RULES = ['image', 'mimes:jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Місткість готелю (максимальна кількість місць) обчислюється на сервері
     * як сума кількості номерів усіх типів — клієнт не може її підмінити.
     */
    protected function prepareForValidation(): void
    {
        $rooms = collect($this->input('rooms', []))
            ->filter(fn ($room) => is_array($room))
            ->values();

        $this->merge([
            'rooms' => $rooms->all(),
            'capacity' => (int) $rooms->sum(fn ($room) => (int) ($room['quantity'] ?? 0)),
        ]);
    }

    /** @return array<string, mixed> */
    protected function baseRules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'short_description' => ['required', 'string', 'min:10', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'stars' => ['required', 'integer', 'between:1,5'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'capacity' => ['required', 'integer', 'between:1,10000'],
            'status' => ['required', Rule::in(array_keys(Hotel::STATUSES))],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => self::IMAGE_RULES,
            'rooms' => ['required', 'array', 'min:1', 'max:20'],
            'rooms.*.id' => ['nullable', 'integer'],
            'rooms.*.name' => ['required', 'string', 'min:2', 'max:100'],
            'rooms.*.description' => ['nullable', 'string', 'max:255'],
            'rooms.*.max_guests' => ['required', 'integer', 'between:1,10'],
            'rooms.*.price_per_night' => ['required', 'integer', 'between:100,500000'],
            'rooms.*.quantity' => ['required', 'integer', 'between:1,1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'назва',
            'description' => 'опис',
            'short_description' => 'короткий опис',
            'category_id' => 'категорія',
            'city' => 'місто',
            'address' => 'адреса',
            'stars' => 'кількість зірок',
            'starts_at' => 'дата початку сезону',
            'ends_at' => 'дата завершення сезону',
            'check_in_time' => 'час заїзду',
            'check_out_time' => 'час виїзду',
            'capacity' => 'кількість місць (номерів)',
            'status' => 'статус',
            'image' => 'зображення',
            'gallery' => 'галерея',
            'gallery.*' => 'фото галереї',
            'rooms' => 'типи номерів',
            'rooms.*.name' => 'назва типу номера',
            'rooms.*.description' => 'опис типу номера',
            'rooms.*.max_guests' => 'місткість номера',
            'rooms.*.price_per_night' => 'ціна за ніч',
            'rooms.*.quantity' => 'кількість номерів',
        ];
    }

    public function messages(): array
    {
        return [
            'ends_at.after' => 'Дата завершення має бути пізнішою за дату початку.',
            'starts_at.after' => 'Для нового сезону дата початку має бути в майбутньому.',
            'capacity.between' => 'Загальна кількість номерів має бути від 1 до 10000.',
            'rooms.required' => 'Додайте щонайменше один тип номера.',
            'rooms.min' => 'Додайте щонайменше один тип номера.',
        ];
    }
}
