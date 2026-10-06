<?php

namespace App\Services\MoorePark;

use App\Models\MoorePark\Room;

class RoomService
{
    public static function validationRules(): array
    {
        return [
            'floor' => ['required', 'string', 'in:'.implode(',', Room::FLOORS)],
            'name' => ['required', 'string', 'max:120'],
            'has_ensuite' => ['nullable', 'boolean'],
            'rent_amount' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function create(array $data): Room
    {
        return Room::create($this->normalize($data));
    }

    public function update(Room $room, array $data): Room
    {
        $room->update($this->normalize($data));

        return $room;
    }

    /**
     * Delete a room if it has no payment history, otherwise throw.
     */
    public function delete(Room $room): void
    {
        if ($room->hasPaymentHistory()) {
            throw new \InvalidArgumentException(
                'Cannot delete a room with payment history. Use archive instead.'
            );
        }

        $room->delete();
    }

    public function archive(Room $room): void
    {
        $room->archive();
    }

    public function unarchive(Room $room): void
    {
        $room->unarchive();
    }

    protected function normalize(array $data): array
    {
        $data['has_ensuite'] = (bool) ($data['has_ensuite'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
