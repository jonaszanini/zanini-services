<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Models\MoorePark\AuditLog;
use App\Models\MoorePark\EtransferEmail;
use App\Models\MoorePark\Setting;
use App\Models\MoorePark\Utility;
use App\Services\MoorePark\ShareLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        protected ShareLinkService $shareLinks
    ) {
    }

    public function index(): View
    {
        return view('admin.moore-park.settings.index', [
            'settings' => Setting::current(),
            'etransferEmails' => EtransferEmail::orderBy('label')->get(),
            'utilities' => Utility::orderBy('name')->get(),
            'auditLogs' => AuditLog::query()->orderByDesc('id')->limit(50)->get(),
            'shareLink' => $this->shareLinks->activeLink(),
            'shareLinkUrl' => session('share_link_url'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'landlord_split_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'manager_split_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $sum = round((float) $validated['landlord_split_percentage'] + (float) $validated['manager_split_percentage'], 2);

        if ($sum !== 100.0) {
            return back()->withErrors([
                'manager_split_percentage' => "The two percentages must add up to 100 (currently {$sum}).",
            ])->withInput();
        }

        Setting::current()->update($validated);

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Split percentages updated.');
    }
}
