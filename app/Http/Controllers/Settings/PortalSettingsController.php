<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pengaturan → Portal Orang Tua: open/close /hasil and share its link. */
class PortalSettingsController extends Controller
{
    public function __construct(private Settings $settings, private ActivityLogger $logger) {}

    public function edit(): Response
    {
        return Inertia::render('Settings/Portal', [
            'enabled' => (bool) $this->settings->get('parent_portal_enabled'),
            'url' => route('portal.show'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $enabled = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        $enabled = filter_var($enabled, FILTER_VALIDATE_BOOLEAN);

        $this->settings->set(['parent_portal_enabled' => $enabled]);
        $this->logger->log('portal.toggled', 'pengaturan', 'Portal orang tua '.($enabled ? 'dibuka' : 'ditutup').'.');

        return back()->with('success', $enabled ? 'Portal orang tua dibuka.' : 'Portal orang tua ditutup.');
    }
}
