<?php

namespace App\Services;

use App\Models\Item;

/**
 * Fat-service example: persistence logic lives here so the controller stays
 * thin (validate -> authorize -> call service -> redirect/view). Validation
 * rules are exposed statically so controllers can do:
 *
 *   $request->validate(array_merge(ItemService::validationRules(), [...]));
 */
class ItemService
{
    public static function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:'.implode(',', Item::STATUSES)],
        ];
    }

    public function create(array $data): Item
    {
        return Item::create($data);
    }

    public function update(Item $item, array $data): Item
    {
        $item->update($data);

        return $item;
    }

    public function delete(Item $item): void
    {
        $item->delete();
    }
}
