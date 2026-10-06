<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Guest;
use App\Services\MoorePark\AssignmentService;
use App\Services\MoorePark\GuestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function __construct(
        protected GuestService $guests,
        protected AssignmentService $assignments
    ) {
    }

    public function index(Request $request): View
    {
        $this->assignments->expireCompletedStays();

        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status', 'active');

        $query = Guest::query()->with(['assignments' => function ($q) {
            $q->currentlyOccupying()->with('room');
        }])->orderBy('name');

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'archived') {
            $query->archived();
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return view('admin.moore-park.guests.index', [
            'guests' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'archivedCount' => Guest::archived()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.moore-park.guests.create', [
            'guest' => new Guest(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(GuestService::validationRules());

        $guest = $this->guests->create($validated, $request->file('photo_id'));

        return redirect()
            ->route('admin.moore-park.guests.index')
            ->with('flash_success', "\"{$guest->name}\" was added.");
    }

    public function edit(Guest $guest): View
    {
        return view('admin.moore-park.guests.edit', [
            'guest' => $guest,
        ]);
    }

    public function update(Request $request, Guest $guest): RedirectResponse
    {
        $validated = $request->validate(GuestService::validationRules());

        $this->guests->update($guest, $validated, $request->file('photo_id'));

        return redirect()
            ->route('admin.moore-park.guests.index')
            ->with('flash_success', "\"{$guest->name}\" was updated.");
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        $name = $guest->name;

        try {
            $this->guests->delete($guest);

            return redirect()
                ->route('admin.moore-park.guests.index')
                ->with('flash_success', "\"{$name}\" was deleted.");
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('admin.moore-park.guests.index')
                ->with('flash_error', $e->getMessage());
        }
    }

    public function archive(Guest $guest): RedirectResponse
    {
        $this->guests->archive($guest);

        return redirect()
            ->route('admin.moore-park.guests.index')
            ->with('flash_success', "\"{$guest->name}\" was archived.");
    }

    public function unarchive(Guest $guest): RedirectResponse
    {
        $this->guests->unarchive($guest);

        return redirect()
            ->route('admin.moore-park.guests.index', ['status' => 'archived'])
            ->with('flash_success', "\"{$guest->name}\" was restored.");
    }
}
