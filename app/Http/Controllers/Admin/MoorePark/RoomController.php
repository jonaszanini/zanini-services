<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Room;
use App\Services\MoorePark\AssignmentService;
use App\Services\MoorePark\RoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(
        protected RoomService $rooms,
        protected AssignmentService $assignments
    ) {
    }

    public function index(Request $request): View
    {
        $this->assignments->expireCompletedStays();

        $status = (string) $request->query('status', 'active');

        $query = Room::query()
            ->with(['assignments' => function ($query) {
                $query->currentlyOccupying()->with('guest');
            }])
            ->orderBy('floor')
            ->orderBy('name');

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'archived') {
            $query->archived();
        }

        $rooms = $query->get()->groupBy('floor');

        return view('admin.moore-park.rooms.index', [
            'roomsByFloor' => $rooms,
            'floors' => Room::FLOORS,
            'floorLabels' => Room::FLOOR_LABELS,
            'status' => $status,
            'archivedCount' => Room::archived()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.moore-park.rooms.create', [
            'room' => new Room(['floor' => Room::FLOOR_BASEMENT, 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(RoomService::validationRules());

        $room = $this->rooms->create($validated);

        return redirect()
            ->route('admin.moore-park.rooms.index')
            ->with('flash_success', "Room \"{$room->name}\" was created.");
    }

    public function edit(Room $room): View
    {
        return view('admin.moore-park.rooms.edit', [
            'room' => $room,
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate(RoomService::validationRules());

        $this->rooms->update($room, $validated);

        return redirect()
            ->route('admin.moore-park.rooms.index')
            ->with('flash_success', "Room \"{$room->name}\" was updated.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        $name = $room->name;

        try {
            $this->rooms->delete($room);

            return redirect()
                ->route('admin.moore-park.rooms.index')
                ->with('flash_success', "Room \"{$name}\" was deleted.");
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('admin.moore-park.rooms.index')
                ->with('flash_error', $e->getMessage());
        }
    }

    public function archive(Room $room): RedirectResponse
    {
        $this->rooms->archive($room);

        return redirect()
            ->route('admin.moore-park.rooms.index')
            ->with('flash_success', "Room \"{$room->name}\" was archived.");
    }

    public function unarchive(Room $room): RedirectResponse
    {
        $this->rooms->unarchive($room);

        return redirect()
            ->route('admin.moore-park.rooms.index', ['status' => 'archived'])
            ->with('flash_success', "Room \"{$room->name}\" was restored.");
    }
}
