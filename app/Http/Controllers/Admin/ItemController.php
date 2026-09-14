<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\ItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(protected ItemService $items)
    {
    }

    public function index(Request $request): View
    {
        $query = Item::query()->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $items = $query->paginate(15)->withQueryString();

        return view('admin.items.index', [
            'items' => $items,
            'statusFilter' => $status ?? '',
        ]);
    }

    public function create(): View
    {
        return view('admin.items.create', [
            'item' => new Item(['status' => Item::STATUS_ACTIVE]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(ItemService::validationRules());

        $item = $this->items->create($validated);

        return redirect()
            ->route('admin.items.index')
            ->with('flash_success', "\"{$item->name}\" was created.");
    }

    public function edit(Item $item): View
    {
        return view('admin.items.edit', [
            'item' => $item,
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $request->validate(ItemService::validationRules());

        $this->items->update($item, $validated);

        return redirect()
            ->route('admin.items.index')
            ->with('flash_success', "\"{$item->name}\" was updated.");
    }

    public function destroy(Item $item): RedirectResponse
    {
        $name = $item->name;

        $this->items->delete($item);

        return redirect()
            ->route('admin.items.index')
            ->with('flash_success', "\"{$name}\" was deleted.");
    }
}
