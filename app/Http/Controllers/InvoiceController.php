<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Booking\Models\Booking;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Invoice\Actions\CreatePersistedInvoiceAction;
use App\Domains\Invoice\Actions\SyncInvoiceFromPaymentAction;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Location\Models\Location;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\RentalFinancial\Models\RentalReceipt;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\User\Models\User;
use App\Support\Calendar\EthiopianCalendarConverter;
use Illuminate\Database\Eloquent\Builder;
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

        /** @var User $user */
        $user = $request->user();
        $isGlobalFinanceOrAdmin = $this->hasGlobalFinanceAccess($user);
        $actorCompanyId = MultiTenantOrganizationGuard::resolveActorCompanyId($user);

        $baseQuery = Invoice::query();

        if (! $isGlobalFinanceOrAdmin) {
            $canViewCompanyInvoices = false;
            if ($actorCompanyId) {
                $companyModel = Company::query()->find($actorCompanyId);
                $membership = $companyModel ? $user->getCompanyMembership($companyModel) : null;
                $canViewCompanyInvoices = MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, $actorCompanyId)
                    || ($membership !== null && $membership->hasPermission('invoice.view'))
                    || ($membership === null && $user->hasPermission('invoice.view'));
            }

            if ($actorCompanyId && $canViewCompanyInvoices) {
                $baseQuery->where(function (Builder $scoped) use ($user): void {
                    $scoped->where('customer_user_id', $user->id)
                        ->orWhere(function (Builder $companyQ) use ($user): void {
                            MultiTenantOrganizationGuard::applyScope($companyQ, $user);
                        });
                });
            } else {
                $baseQuery->where('customer_user_id', $user->id);
            }
        }

        // Live database-driven KPI totals across the actor's scoped invoices
        $summaryRow = (clone $baseQuery)
            ->selectRaw('
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN payment_status != ? THEN total_amount_etb ELSE 0 END), 0) as total_billed_etb,
                COALESCE(SUM(CASE WHEN payment_status != ? THEN paid_amount_etb ELSE 0 END), 0) as collected_etb,
                COALESCE(SUM(CASE WHEN payment_status != ? THEN outstanding_balance_etb ELSE 0 END), 0) as outstanding_etb,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as partially_paid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as unpaid_count,
                SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as voided_count,
                SUM(CASE WHEN payment_status IN (?, ?) THEN 1 ELSE 0 END) as open_count
            ', ['voided', 'voided', 'voided', 'paid', 'partially_paid', 'unpaid', 'voided', 'unpaid', 'partially_paid'])
            ->first();

        $statusFilter = trim((string) $request->query('payment_status', ''));
        $serviceFilter = trim((string) $request->query('service_type', ''));
        $search = trim((string) $request->query('q', ''));
        $requestedPerPage = (int) $request->query('per_page', 10);
        $perPage = in_array($requestedPerPage, [10, 15, 25, 50], true) ? $requestedPerPage : 10;

        $requestedTab = (string) $request->query('tab', '');
        $activeTab = in_array($requestedTab, ['invoices', 'payments', 'rental'], true)
            ? $requestedTab
            : ($request->has('payments_page')
                ? 'payments'
                : ($request->has('rental_page') ? 'rental' : 'invoices'));

        $query = (clone $baseQuery)
            ->with([
                'company:id,legal_name,tin_number',
                'customer:id,name,phone',
                'reference',
                'lineItems:id,invoice_id,description,quantity,unit_price_etb,tax_amount_etb,line_total_etb',
            ])
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

        if ($statusFilter !== '') {
            $query->where('payment_status', $statusFilter);
        }

        if ($serviceFilter !== '') {
            $query->where('service_type', $serviceFilter);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $nested) use ($like): void {
                $nested->where('invoice_number', 'like', $like)
                    ->orWhere('customer_name_snapshot', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereHas('lineItems', static fn (Builder $liq): Builder => $liq->where('description', 'like', $like))
                    ->orWhereHas('customer', function (Builder $custQuery) use ($like): void {
                        $custQuery->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });
            });
        }

        $invoices = $query
            ->paginate($perPage, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'invoices']);

        $canSyncPayments = $isGlobalFinanceOrAdmin;
        $unsyncedPaymentsCount = 0;
        if ($canSyncPayments) {
            $invoicedPaymentIds = Invoice::query()
                ->where('reference_type', Payment::class)
                ->whereNotNull('reference_id')
                ->pluck('reference_id')
                ->all();

            $unsyncedPaymentsCount = Payment::query()
                ->where('status', PaymentStatus::Successful->value)
                ->where('payable_type', '!=', Invoice::class)
                ->when($invoicedPaymentIds !== [], static fn (Builder $pq): Builder => $pq->whereNotIn('id', $invoicedPaymentIds))
                ->count();
        }

        $company = $actorCompanyId ? Company::query()->find($actorCompanyId) : null;
        $canCreateInvoice = $user->can('create', [Invoice::class, $company]);

        $paymentReceipts = Payment::query()
            ->with(['customer:id,name,phone', 'property:id,title_en'])
            ->where('status', PaymentStatus::Successful->value)
            ->when(! $isGlobalFinanceOrAdmin, static fn (Builder $pq): Builder => $pq->where('customer_user_id', $user->id))
            ->when($search !== '', function (Builder $pq) use ($search): void {
                $like = '%'.$search.'%';
                $pq->where(function (Builder $nested) use ($like): void {
                    $nested->where('reference_code', 'like', $like)
                        ->orWhere('transaction_id', 'like', $like)
                        ->orWhereHas('customer', static fn (Builder $cq): Builder => $cq->where('name', 'like', $like));
                });
            })
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'payments_page')
            ->withQueryString()
            ->appends(['tab' => 'payments']);

        $rentalReceipts = RentalReceipt::query()
            ->with(['lease.property:id,title_en', 'payer:id,name', 'recipient:id,name'])
            ->when(! $isGlobalFinanceOrAdmin, static function (Builder $rq) use ($user): void {
                $rq->where(static function (Builder $partyQuery) use ($user): void {
                    $partyQuery->where('payer_user_id', $user->id)
                        ->orWhere('recipient_user_id', $user->id);
                });
            })
            ->when($search !== '', function (Builder $rq) use ($search): void {
                $like = '%'.$search.'%';
                $rq->where('receipt_number', 'like', $like);
            })
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'rental_page')
            ->withQueryString()
            ->appends(['tab' => 'rental']);

        return view('invoices.index', [
            'invoices' => $invoices,
            'paymentReceipts' => $paymentReceipts,
            'rentalReceipts' => $rentalReceipts,
            'statusFilter' => $statusFilter,
            'serviceFilter' => $serviceFilter,
            'search' => $search,
            'perPage' => $perPage,
            'activeTab' => $activeTab,
            'canSyncPayments' => $canSyncPayments,
            'canCreateInvoice' => $canCreateInvoice,
            'unsyncedPaymentsCount' => $unsyncedPaymentsCount,
            'isGlobalFinanceOrAdmin' => $isGlobalFinanceOrAdmin,
            'stats' => [
                'total_count' => (int) ($summaryRow->total_count ?? 0),
                'total_billed_etb' => (float) ($summaryRow->total_billed_etb ?? 0.0),
                'collected_etb' => (float) ($summaryRow->collected_etb ?? 0.0),
                'outstanding_etb' => (float) ($summaryRow->outstanding_etb ?? 0.0),
                'paid_count' => (int) ($summaryRow->paid_count ?? 0),
                'partially_paid_count' => (int) ($summaryRow->partially_paid_count ?? 0),
                'unpaid_count' => (int) ($summaryRow->unpaid_count ?? 0),
                'voided_count' => (int) ($summaryRow->voided_count ?? 0),
                'open_count' => (int) ($summaryRow->open_count ?? 0),
                'receipts_count' => $paymentReceipts->total() + $rentalReceipts->total(),
            ],
        ]);
    }

    public function syncPayments(Request $request, SyncInvoiceFromPaymentAction $syncAction): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->hasGlobalFinanceAccess($user)) {
            abort(403, __('Authorized finance or administrator access required to synchronize settled payments into invoices.'));
        }

        $createdCount = $syncAction->syncAllSettled();

        return redirect()
            ->route('invoices.index')
            ->with('status', $createdCount > 0
                ? __('Synchronized :count real settled platform payment(s) into official ETB invoices.', ['count' => $createdCount])
                : __('All settled platform payments already have synchronized ETB invoices.'));
    }

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $actorCompanyId = MultiTenantOrganizationGuard::resolveActorCompanyId($user);
        $company = $actorCompanyId ? Company::query()->find($actorCompanyId) : null;

        $this->authorize('create', [Invoice::class, $company]);

        $companies = $actorCompanyId
            ? Company::query()->where('id', $actorCompanyId)->get()
            : Company::query()->where('status', 'active')->orWhere('status', 'verified')->limit(15)->get();

        if ($companies->isEmpty()) {
            $companies = Company::query()->limit(5)->get();
        }

        $customers = User::query()->where('status', 'active')->orderBy('name')->limit(50)->get();
        if ($customers->isEmpty()) {
            $customers = User::query()->limit(10)->get();
        }

        $locations = Location::query()->limit(20)->get();

        // Real platform transactions available for 1-click pre-fill instead of dummy values
        $prefillTransactions = $this->buildPrefillTransactions($user, $actorCompanyId);

        return view('invoices.create', [
            'companies' => $companies,
            'customers' => $customers,
            'locations' => $locations,
            'prefillTransactions' => $prefillTransactions,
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
            'reference_type' => 'nullable|string|max:160',
            'reference_id' => 'nullable|integer|min:1',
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

        $allowedRefs = [
            Booking::class,
            PropertyOffer::class,
            RentSchedule::class,
            Payment::class,
        ];
        if (! empty($validated['reference_type']) && ! in_array($validated['reference_type'], $allowedRefs, true)) {
            unset($validated['reference_type'], $validated['reference_id']);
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
            ->with(['company', 'branch', 'customer', 'lineItems', 'reference'])
            ->firstOrFail();

        $this->authorize('view', $invoice);

        $ethDate = EthiopianCalendarConverter::fromGregorian($invoice->issue_date)->format('en');

        $invoicePayments = Payment::query()
            ->where('payable_type', Invoice::class)
            ->where('payable_id', $invoice->id)
            ->latest('id')
            ->get();

        return view('invoices.show', [
            'invoice' => $invoice,
            'ethDate' => $ethDate,
            'invoicePayments' => $invoicePayments,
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

    private function hasGlobalFinanceAccess(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasRole('finance_officer')
            || $user->hasRole('finance_manager')
            || $user->hasPermission('payment.reconcile');
    }

    /**
     * Gather real platform Bookings, Rent Schedules, and Offers for /invoices/create pre-fill.
     *
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     customer_user_id: int,
     *     service_type: string,
     *     reference_type: string,
     *     reference_id: int,
     *     description: string,
     *     unit_price_etb: float
     * }>
     */
    private function buildPrefillTransactions(User $user, ?int $actorCompanyId): array
    {
        $items = [];
        $isGlobal = $this->hasGlobalFinanceAccess($user);

        if (! $isGlobal && ! $actorCompanyId) {
            return [];
        }

        $bookings = Booking::query()
            ->with(['property:id,title_en,company_id', 'guest:id,name'])
            ->when(! $isGlobal && $actorCompanyId, static function (Builder $q) use ($actorCompanyId): void {
                $q->whereHas('property', static fn (Builder $pq): Builder => $pq->where('company_id', $actorCompanyId));
            })
            ->latest('id')
            ->limit(15)
            ->get();

        foreach ($bookings as $booking) {
            if (! $booking->guest_user_id) {
                continue;
            }

            $propName = $booking->property?->title_en ?? 'Stay Property';
            $items[] = [
                'key' => 'booking_'.$booking->id,
                'label' => sprintf(
                    'Booking %s — %s (ETB %s)',
                    $booking->booking_code,
                    $booking->guest?->name ?? 'Guest',
                    number_format((float) $booking->accommodation_net_subtotal_etb, 2)
                ),
                'customer_user_id' => (int) $booking->guest_user_id,
                'service_type' => 'short_stay',
                'reference_type' => Booking::class,
                'reference_id' => (int) $booking->id,
                'description' => "Short-Stay Booking {$booking->booking_code} — {$propName}",
                'unit_price_etb' => round((float) $booking->accommodation_net_subtotal_etb, 2),
            ];
        }

        $schedules = RentSchedule::query()
            ->with(['lease.property:id,title_en,company_id', 'lease.tenant:id,name'])
            ->where('outstanding_balance_etb', '>', 0)
            ->when(! $isGlobal && $actorCompanyId, static function (Builder $q) use ($actorCompanyId): void {
                $q->whereHas('lease.property', static fn (Builder $pq): Builder => $pq->where('company_id', $actorCompanyId));
            })
            ->orderBy('due_date')
            ->limit(15)
            ->get();

        foreach ($schedules as $schedule) {
            $tenant = $schedule->lease?->tenant;
            if (! $tenant) {
                continue;
            }

            $propName = $schedule->lease?->property?->title_en ?? 'Leased Property';
            $items[] = [
                'key' => 'rent_'.$schedule->id,
                'label' => sprintf(
                    'Rent %s — %s (Due ETB %s)',
                    $schedule->period_label,
                    $tenant->name,
                    number_format((float) $schedule->outstanding_balance_etb, 2)
                ),
                'customer_user_id' => (int) $tenant->id,
                'service_type' => 'rent',
                'reference_type' => RentSchedule::class,
                'reference_id' => (int) $schedule->id,
                'description' => "Rent Installment ({$schedule->period_label}) — {$propName}",
                'unit_price_etb' => round((float) $schedule->outstanding_balance_etb, 2),
            ];
        }

        $offers = PropertyOffer::query()
            ->with(['property:id,title_en,company_id', 'buyer:id,name'])
            ->whereIn('status', ['accepted', 'contract_signed'])
            ->when(! $isGlobal && $actorCompanyId, static function (Builder $q) use ($actorCompanyId): void {
                $q->whereHas('property', static fn (Builder $pq): Builder => $pq->where('company_id', $actorCompanyId));
            })
            ->latest('id')
            ->limit(10)
            ->get();

        foreach ($offers as $offer) {
            if (! $offer->buyer_user_id) {
                continue;
            }

            $propName = $offer->property?->title_en ?? 'Property';
            $amount = (float) ($offer->offered_amount_etb ?? $offer->agreed_price_etb ?? 0);
            $items[] = [
                'key' => 'offer_'.$offer->id,
                'label' => sprintf(
                    'Offer #%d — %s (ETB %s)',
                    $offer->id,
                    $offer->buyer?->name ?? 'Buyer',
                    number_format($amount, 2)
                ),
                'customer_user_id' => (int) $offer->buyer_user_id,
                'service_type' => 'lease',
                'reference_type' => PropertyOffer::class,
                'reference_id' => (int) $offer->id,
                'description' => "Property Sale Agreement (Offer #{$offer->id}) — {$propName}",
                'unit_price_etb' => round($amount, 2),
            ];
        }

        return $items;
    }
}
