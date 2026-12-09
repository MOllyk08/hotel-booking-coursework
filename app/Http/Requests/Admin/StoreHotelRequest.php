<?php

namespace App\Http\Requests\Admin;

class StoreHotelRequest extends HotelRequest
{
    public function rules(): array
    {
        return array_merge($this->baseRules(), [
            // Для нового готелю дата початку сезону — лише майбутня.
            'starts_at' => ['required', 'date', 'after:now'],
            'image' => array_merge(['required'], self::IMAGE_RULES),
        ]);
    }
}
