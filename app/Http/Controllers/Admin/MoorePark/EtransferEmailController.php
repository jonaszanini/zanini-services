<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\EtransferEmail;
use App\Services\MoorePark\EtransferEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EtransferEmailController extends Controller
{
    public function __construct(protected EtransferEmailService $emails)
    {
    }

    public function create(): View
    {
        return view('admin.moore-park.etransfer-emails.create', [
            'etransferEmail' => new EtransferEmail(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(EtransferEmailService::validationRules());

        $this->emails->create($validated);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'eTransfer email added.');
    }

    public function edit(EtransferEmail $etransferEmail): View
    {
        return view('admin.moore-park.etransfer-emails.edit', [
            'etransferEmail' => $etransferEmail,
        ]);
    }

    public function update(Request $request, EtransferEmail $etransferEmail): RedirectResponse
    {
        $validated = $request->validate(EtransferEmailService::validationRules());

        $this->emails->update($etransferEmail, $validated);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'eTransfer email updated.');
    }

    public function destroy(EtransferEmail $etransferEmail): RedirectResponse
    {
        $this->emails->delete($etransferEmail);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'eTransfer email removed.');
    }
}
