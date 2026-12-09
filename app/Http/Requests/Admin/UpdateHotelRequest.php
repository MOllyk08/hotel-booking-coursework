<?php

namespace App\Http\Requests\Admin;

use App\Models\Hotel;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateHotelRequest extends HotelRequest
{
    public function rules(): array
    {
        /** @var Hotel $hotel */
        $hotel = $this->route('hotel');

        // Незмінену дату початку минулого сезону дозволено зберегти,
        // а нову дату початку можна встановити лише в майбутньому.
        $startsChanged = ! $this->filled('starts_at')
            || ! Carbon::parse($this->input('starts_at'))->equalTo($hotel->starts_at->copy()->startOfMinute());

        return array_merge($this->baseRules(), [
            'starts_at' => $startsChanged ? ['required', 'date', 'after:now'] : ['required', 'date'],
            'image' => array_merge(['nullable'], self::IMAGE_RULES),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ]);
    }

    /** Додаткові перевірки, що залежать від наявних бронювань. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Hotel $hotel */
            $hotel = $this->route('hotel');
            $availability = app(AvailabilityService::class);
            $submitted = collect($this->input('rooms', []));
            $submittedIds = $submitted->pluck('id')->filter()->map(fn ($id) => (int) $id);
            $rooms = $hotel->rooms()->get()->keyBy('id');

            foreach ($submittedIds as $id) {
                if (! $rooms->has($id)) {
                    $validator->errors()->add('rooms', 'Тип номера не належить цьому готелю.');

                    return;
                }
            }

            // Не можна видалити тип номера, на який є бронювання.
            $rooms->reject(fn (Room $room) => $submittedIds->contains($room->id))
                ->each(function (Room $room) use ($validator) {
                    if ($room->bookings()->exists()) {
                        $validator->errors()->add('rooms', "Тип номера «{$room->name}» має бронювання — видалити його не можна.");
                    }
                });

            // Не можна зменшити кількість номерів нижче фактичної кількості активних бронювань.
            foreach ($submitted as $index => $data) {
                $room = isset($data['id']) ? $rooms->get((int) $data['id']) : null;
                if ($room) {
                    $peak = $availability->peakFutureOccupancy($room);
                    if ((int) $data['quantity'] < $peak) {
                        $validator->errors()->add("rooms.$index.quantity",
                            "Кількість номерів «{$room->name}» не може бути меншою за кількість активних бронювань ({$peak}).");
                    }
                }
            }

            $hotelPeak = $availability->peakFutureOccupancy($hotel);
            if ((int) $this->input('capacity') < $hotelPeak) {
                $validator->errors()->add('capacity',
                    "Місткість не може бути меншою за кількість активних бронювань ({$hotelPeak}).");
            }
        }];
    }
}
