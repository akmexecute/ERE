<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Inventory\Actions\ExpireInventoryHoldsAction;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Enums\InventoryTransactionType;
use App\Domains\Inventory\Exceptions\InventoryConflictException;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class InventoryHoldController extends Controller
{
    private function authorizeAdminAccess(Request $request): void
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $allowed = $user->hasAnyRole([
            'super_admin',
            'platform_admin',
            'property_admin',
            'finance_officer',
            'customer_support',
        ]) || $user->hasPermission('inventory.holds.manage');

        if (! $allowed) {
            abort(403, 'Unauthorized: Inventory hold administration privileges are required.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeAdminAccess($request);

        $query = InventoryHold::query()
            ->with(['customer', 'property', 'projectUnit.project', 'payment', 'releasedBy', 'listing'])
            ->orderByDesc('is_blocking')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('hold_status', (string) $request->query('status'));
        }

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', (string) $request->query('transaction_type'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('hold_code', 'like', "%{$term}%")
                    ->orWhere('payment_reference', 'like', "%{$term}%");
            });
        }

        $holds = $query->paginate(20)->withQueryString();

        $stats = [
            'active_blocking' => InventoryHold::query()->activeUnexpired()->count(),
            'temporary_checkout' => InventoryHold::query()
                ->activeUnexpired()
                ->whereIn('hold_status', [InventoryHoldStatus::Held->value, InventoryHoldStatus::PaymentPending->value])
                ->count(),
            'committed_reserved_or_occupied' => InventoryHold::query()
                ->blocking()
                ->whereIn('hold_status', [InventoryHoldStatus::Reserved->value, InventoryHoldStatus::Occupied->value])
                ->count(),
            'sold_locked' => InventoryHold::query()
                ->where('hold_status', InventoryHoldStatus::Sold->value)
                ->count(),
            'expired_or_released' => InventoryHold::query()
                ->whereIn('hold_status', [
                    InventoryHoldStatus::Expired->value,
                    InventoryHoldStatus::Released->value,
                    InventoryHoldStatus::Cancelled->value,
                ])
                ->count(),
        ];

        return view('admin.inventory-holds.index', [
            'holds' => $holds,
            'stats' => $stats,
            'holdStatuses' => InventoryHoldStatus::cases(),
            'transactionTypes' => InventoryTransactionType::cases(),
        ]);
    }

    public function forceRelease(
        InventoryHold $hold,
        Request $request,
        InventoryHoldService $holdService
    ): RedirectResponse {
        $this->authorizeAdminAccess($request);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:400'],
        ]);

        try {
            $updated = $holdService->forceReleaseHold(
                hold: $hold,
                admin: $request->user(),
                reason: (string) $validated['reason'],
            );
        } catch (InventoryConflictException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory-holds.index')
            ->with('status', "Hold #{$updated->hold_code} force-released and inventory restored.");
    }

    public function sweepExpired(Request $request, ExpireInventoryHoldsAction $expireAction): RedirectResponse
    {
        $this->authorizeAdminAccess($request);

        $summary = $expireAction->execute();

        return redirect()->route('admin.inventory-holds.index')
            ->with('status', sprintf(
                'Hold expiration sweep completed: %d hold(s), %d booking(s), %d unit reservation(s), %d elapsed lease(s) released.',
                $summary['expired_holds'],
                $summary['expired_bookings'],
                $summary['expired_unit_reservations'],
                $summary['completed_leases'],
            ));
    }
}
