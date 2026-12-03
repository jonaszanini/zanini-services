<?php

namespace App\Http\Controllers\Admin\MoorePark;

use App\Http\Controllers\Controller;
use App\Services\MoorePark\ShareLinkService;
use Illuminate\Http\RedirectResponse;

class ShareLinkController extends Controller
{
    public function __construct(
        protected ShareLinkService $shareLinks
    ) {
    }

    public function generate(): RedirectResponse
    {
        $result = $this->shareLinks->generate();

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Link para parceira criado. Copie agora, o token completo não será mostrado de novo.')
            ->with('share_link_url', $result['url']);
    }

    public function regenerate(): RedirectResponse
    {
        $result = $this->shareLinks->regenerate();

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Link regenerado. O link anterior foi revogado. Copie o novo link agora.')
            ->with('share_link_url', $result['url']);
    }

    public function revoke(): RedirectResponse
    {
        $this->shareLinks->revoke();

        return redirect()
            ->route('admin.moore-park.settings.index')
            ->with('flash_success', 'Link revogado.');
    }
}