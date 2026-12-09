<?php

namespace App\Http\Requests;

use App\Services\BookingService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Первинна перевірка форми бронювання. Бізнес-правила (сезон, наявність
 * номерів, повторні бронювання) перевіряє BookingService у транзакції.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $in = strtotime((string) $this->input('check_in'));
                    $out = strtotime((string) $value);
                    if ($in && $out && ($out - $in) / 86400 > BookingService::MAX_NIGHTS) {
                        $fail('Максимальна тривалість проживання — '.BookingService::MAX_NIGHTS.' ночей.');
                    }
                }],
            'guests' => ['required', 'integer', 'between:1,10'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'room_id' => 'тип номера',
            'check_in' => 'дата заїзду',
            'check_out' => 'дата виїзду',
            'guests' => 'кількість гостей',
            'comment' => 'побажання',
        ];
    }

    public function messages(): array
    {
        return [
            'check_in.after_or_equal' => 'Дата заїзду не може бути в минулому.',
            'check_out.after' => 'Дата виїзду має бути пізнішою за дату заїзду.',
        ];
    }
}
