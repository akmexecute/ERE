<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Invoice\Actions\CreatePersistedInvoiceAction;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Location\Models\Location;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\User\Models\User;
use App\Support\Calendar\EthiopianCalendarConverter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class InvoiceController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $user = $request->user();
        $isGlobalAdmin = $user->hasRole('super_admin') || $user->hasRole('platform_admin');

        $query = Invoice::query()
            ->with(['company', 'customer'])
            ->orderByDesc('issue_date')
            ->orderByDesc('created_at');

        if (! $isGlobalAdmin) {
            $actorCompanyId = MultiTenantOrganizationGuard::resolveActorCompanyId($user);

            if ($actorCompanyId) {
                MultiTenantOrganizationGuard::applyScope($query, $user);
            } else {
                // Customer / Tenant view (only their own invoices)
                $query->where('customer_user_id', $user->id);
            }
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->query('payment_status'));
        }

        if ($request->filled('service_type')) {
            $query->where('service_type', $request->query('service_type'));
        }

        $invoices = $query->paginate(15)->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $actorCompanyId = MultiTenantOrganizationGuard::resolveActorCompanyId($user);
        $company = $actorCompanyId ? Company::query()->find($actorCompanyId) : null;

        $this->authorize('create', [Invoice::class, $company]);

        $companies = $actorCompanyId
            ? Company::query()->where('id', $actorCompanyId)->get()
            : Company::query()->where('status', 'active')->limit(10)->get();

        if ($companies->isEmpty()) {
            $companies = Company::query()->limit(5)->get();
        }

        $customers = User::query()->where('status', 'active')->limit(30)->get();
        if ($customers->isEmpty()) {
            $customers = User::query()->limit(10)->get();
        }

        $locations = Location::query()->limit(20)->get();

        return view('invoices.create', [
            'companies' => $companies,
            'customers' => $customers,
            'locations' => $locations,
        ]);
    }

    public function store(
        Request $request,
        CreatePersistedInvoiceAction $action
    ): RedirectResponse {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'branch_id' => 'nullable|exists:company_branches,id',
            'customer_user_id' => 'required|exists:users,id',
            'service_type' => 'required|string|in:rent,lease,maintenance,commission,short_stay,other',
            'location_id' => 'nullable|exists:locations,id',
            'issue_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:issue_date',
            'paid_amount_etb' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'nullable|numeric|min:0.01',
            'items.*.unit_price_etb' => 'required|numeric|min:0',
        ]);

        $user = $request->user();
        $company = Company::query()->findOrFail((int) $validated['company_id']);

        $this->authorize('create', [Invoice::class, $company]);

        if (! empty($validated['branch_id'])) {
            $branchValid = CompanyBranch::query()
                ->where('id', (int) $validated['branch_id'])
                ->where('company_id', $company->id)
                ->exists();

            if (! $branchValid) {
                throw ValidationException::withMessages([
                    'branch_id' => ['The selected branch does not belong to this company.'],
                ]);
            }

            $membership = $user->getCompanyMembership($company);
            if ($membership && ! $membership->hasBranchAccess((int) $validated['branch_id'])) {
                abort(403, 'You do not have authorization to issue invoices for this branch.');
            }
        }

        $invoice = $action->execute($request->user(), $validated);

        return redirect()->route('invoices.show', $invoice->uuid)
            ->with('status', "Invoice {$invoice->invoice_number} created and persisted successfully.");
    }

    public function show(string $uuid, Request $request): View
    {
        /** @var Invoice $invoice */
        $invoice = Invoice::query()
            ->where('uuid', $uuid)
            ->with(['company', 'branch', 'customer', 'lineItems'])
            ->firstOrFail();

        $this->authorize('view', $invoice);

        $ethDate = EthiopianCalendarConverter::fromGregorian($invoice->issue_date)->format('en');

        return view('invoices.show', [
            'invoice' => $invoice,
            'ethDate' => $ethDate,
        ]);
    }

    public function print(string $uuid, Request $request): View
    {
        /** @var Invoice $invoice */
        $invoice = Invoice::query()
            ->where('uuid', $uuid)
            ->with(['company', 'branch', 'customer', 'lineItems'])
            ->firstOrFail();

        $this->authorize('print', $invoice);

        $ethDateEn = EthiopianCalendarConverter::fromGregorian($invoice->issue_date)->format('en');
        $ethDateAm = EthiopianCalendarConverter::fromGregorian($invoice->issue_date)->format('am');

        return view('invoices.print', [
            'invoice' => $invoice,
            'ethDateEn' => $ethDateEn,
            'ethDateAm' => $ethDateAm,
        ]);
    }

    public function void(string $uuid, Request $request): RedirectResponse
    {
        /** @var Invoice $invoice */
        $invoice = Invoice::query()->where('uuid', $uuid)->firstOrFail();

        $this->authorize('void', $invoice);

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $user = $request->user();
        $oldStatus = $invoice->payment_status;

        try {
            $invoice->voidInvoice($user, $validated['reason']);

            app(AuditService::class)->log(
                action: 'invoice.voided',
                auditable: $invoice,
                oldValues: ['payment_status' => $oldStatus],
                newValues: ['payment_status' => 'voided'],
                reason: $validated['reason'],
                userId: $user->id
            );
        } catch (\DomainException $e) {
            return redirect()->route('invoices.show', $invoice->uuid)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice->uuid)
            ->with('status', "Invoice {$invoice->invoice_number} has been voided successfully.");
    }
}
