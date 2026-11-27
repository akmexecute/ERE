<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Property\Models\Property;
use App\Domains\WhiteLabel\Models\WhiteLabelTenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class WhiteLabelPortalController extends Controller
{
    public function index(string $tenant_slug, Request $request): View
    {
        $tenant = WhiteLabelTenant::query()
            ->where('tenant_slug', strtolower(trim($tenant_slug)))
            ->where('is_active', true)
            ->with('company')
            ->firstOrFail();

        // Single Property Core convergence: load properties associated with tenant's company
        $properties = Property::query()
            ->where('company_id', $tenant->company_id)
            ->whereIn('status', ['available', 'active'])
            ->with(['listings'])
            ->limit(12)
            ->get();

        return view('portal.index', [
            'tenant' => $tenant,
            'company' => $tenant->company,
            'properties' => $properties,
            'enabledModules' => $tenant->enabled_modules ?? WhiteLabelTenant::ALL_MODULES,
        ]);
    }
}
