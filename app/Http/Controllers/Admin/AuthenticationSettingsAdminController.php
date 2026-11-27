<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AuthenticationSettingsAdminController extends Controller
{
    public function __construct(
        private readonly AuthenticationModeService $authModeService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! ($user->hasRole('super_admin') || $user->hasRole('platform_admin') || $user->hasPermission('security.manage') || $user->hasPermission('security.view'))) {
            abort(403, 'Unauthorized access to platform authentication settings.');
        }

        $meta = $this->authModeService->getMetadata();

        return view('admin.settings.authentication', [
            'activeMode' => $meta['mode'],
            'updatedAt' => $meta['updated_at'],
            'updatedByName' => $meta['updated_by_name'],
            'canManage' => $user->hasRole('super_admin') || $user->hasRole('platform_admin') || $user->hasPermission('security.manage'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! ($user->hasRole('super_admin') || $user->hasRole('platform_admin') || $user->hasPermission('security.manage'))) {
            abort(403, 'Unauthorized to modify platform authentication settings.');
        }

        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:otp,password'],
        ]);

        $this->authModeService->setActiveMode(
            mode: $validated['mode'],
            adminUserId: $user->id
        );

        $modeLabel = $validated['mode'] === 'password' ? 'Normal Login (Email & Password)' : 'OTP Login (Phone & Verification Code)';

        return redirect()->route('admin.settings.authentication.index')
            ->with('status', "Primary authentication mode successfully updated to {$modeLabel}.");
    }
}
