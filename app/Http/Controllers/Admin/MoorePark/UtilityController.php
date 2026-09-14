<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\Utility;
use App\Services\MoorePark\UtilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UtilityController extends Controller
{
    public function __construct(protected UtilityService $utilities)
    {
    }

    public function create(): View
    {
        return view('admin.moore-park.utilities.create', [
            'utility' => new Utility(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(UtilityService::validationRules());

        $this->utilities->create($validated);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Utility added.');
    }

    public function edit(Utility $utility): View
    {
        return view('admin.moore-park.utilities.edit', [
            'utility' => $utility,
        ]);
    }

    public function update(Request $request, Utility $utility): RedirectResponse
    {
        $validated = $request->validate(UtilityService::validationRules());

        $this->utilities->update($utility, $validated);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Utility updated.');
    }

    public function destroy(Utility $utility): RedirectResponse
    {
        $this->utilities->delete($utility);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Utility removed.');
    }
}
