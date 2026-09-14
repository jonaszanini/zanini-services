<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Assignment;
use App\Models\MoorePark\Guest;
use App\Models\MoorePark\Room;
use App\Services\MoorePark\AssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(protected AssignmentService $assignments)
    {
    }

    public function create(Request $request): View
    {
        $this->assignments->expireCompletedStays();

        $assignedGuestIds = Assignment::currentlyOccupying()->pluck('guest_id');

        return view('admin.moore-park.assignments.create', [
            'assignment' => new Assignment([
                'room_id' => $request->query('room_id'),
                'start_date' => now()->toDateString(),
                'is_long_term' => true,
            ]),
            'rooms' => Room::where('is_active', true)->orderBy('floor')->orderBy('name')->get(),
            'guests' => Guest::whereNotIn('id', $assignedGuestIds)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(AssignmentService::creationValidationRules());

        $assignment = $this->assignments->create($validated);

        return redirect()
            ->route('admin.moore-park.rooms.index')
            ->with('flash_success', "{$assignment->guest->name} was assigned to {$assignment->room->name}.");
    }

    public function edit(Assignment $assignment): View
    {
        return view('admin.moore-park.assignments.edit', [
            'assignment' => $assignment->load(['room', 'guest', 'deposit']),
        ]);
    }

    public function update(Request $request, Assignment $assignment): RedirectResponse
    {
        $validated = $request->validate(AssignmentService::updateValidationRules());

        $this->assignments->update($assignment, $validated);

        return redirect()
            ->route('admin.moore-park.rooms.index')
            ->with('flash_success', 'Assignment updated.');
    }

    public function end(Request $request, Assignment $assignment): RedirectResponse
    {
        $validated = $request->validate([
            'end_date' => ['nullable', 'date'],
        ]);

        $this->assignments->end($assignment, $validated['end_date'] ?? null);

        return redirect()
            ->route('admin.moore-park.rooms.index')
            ->with('flash_success', "{$assignment->guest->name}'s stay was ended.");
    }
}
