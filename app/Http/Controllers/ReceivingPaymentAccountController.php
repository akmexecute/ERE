<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Payment\Models\ReceivingPaymentAccount;
use App\Domains\User\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class ReceivingPaymentAccountController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageAccounts($user)) {
            abort(403, __('Finance officer or administrator access required to manage official escrow accounts.'));
        }

        $accounts = ReceivingPaymentAccount::query()
            ->with(['createdBy:id,name', 'updatedBy:id,name'])
            ->ordered()
            ->get();

        $activeCount = $accounts->where('is_active', true)->count();
        $inactiveCount = $accounts->where('is_active', false)->count();
        $primaryAccount = $accounts->firstWhere('is_primary', true) ?? $accounts->firstWhere('is_active', true);

        return view('admin.payments.accounts', [
            'user' => $user,
            'accounts' => $accounts,
            'totalCount' => $accounts->count(),
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
            'primaryAccount' => $primaryAccount,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageAccounts($user)) {
            abort(403, __('Finance officer or administrator access required to create official escrow accounts.'));
        }

        $validated = $this->validateAccount($request);
        $method = (string) ($validated['method'] ?? 'bank_transfer');
        $isPrimary = $request->boolean('is_primary');
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($isPrimary) {
            $isActive = true;
        }

        $account = DB::transaction(function () use ($validated, $method, $isPrimary, $isActive, $user): ReceivingPaymentAccount {
            if ($isPrimary) {
                ReceivingPaymentAccount::query()
                    ->where('method', $method)
                    ->update(['is_primary' => false]);
            }

            $created = ReceivingPaymentAccount::create([
                'account_scope' => (string) ($validated['account_scope'] ?? 'platform_escrow'),
                'method' => $method,
                'bank_name' => trim((string) $validated['bank_name']),
                'account_name' => trim((string) $validated['account_name']),
                'account_number' => trim((string) $validated['account_number']),
                'branch_name' => $this->nullableTrim($validated['branch_name'] ?? null),
                'swift_code' => $this->nullableUpperTrim($validated['swift_code'] ?? null),
                'instructions' => $this->nullableTrim($validated['instructions'] ?? null),
                'is_active' => $isActive,
                'is_primary' => $isPrimary,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'created_by_user_id' => $user->id,
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditService->log(
                action: 'receiving_payment_account.created',
                auditable: $created,
                oldValues: null,
                newValues: $created->only([
                    'bank_name',
                    'account_name',
                    'account_number',
                    'branch_name',
                    'swift_code',
                    'is_active',
                    'is_primary',
                    'sort_order',
                ]),
                reason: 'Created official platform escrow receiving account.',
                userId: $user->id,
            );

            return $created;
        });

        return redirect()
            ->route('admin.payments.accounts.index')
            ->with('success', __('Official escrow account ":bank" added successfully.', ['bank' => $account->bank_name]));
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageAccounts($user)) {
            abort(403, __('Finance officer or administrator access required to update official escrow accounts.'));
        }

        $account = ReceivingPaymentAccount::query()->where('uuid', $uuid)->firstOrFail();
        $validated = $this->validateAccount($request);

        $method = (string) ($validated['method'] ?? $account->method);
        $isPrimary = $request->has('is_primary') ? $request->boolean('is_primary') : (bool) $account->is_primary;
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : (bool) $account->is_active;

        if ($isPrimary && ! $isActive) {
            $isActive = true;
        }

        DB::transaction(function () use ($account, $validated, $method, $isPrimary, $isActive, $user): void {
            $oldValues = $account->only([
                'bank_name',
                'account_name',
                'account_number',
                'branch_name',
                'swift_code',
                'instructions',
                'is_active',
                'is_primary',
                'sort_order',
            ]);

            if ($isPrimary) {
                ReceivingPaymentAccount::query()
                    ->where('method', $method)
                    ->whereKeyNot($account->id)
                    ->update(['is_primary' => false]);
            }

            $account->update([
                'account_scope' => (string) ($validated['account_scope'] ?? $account->account_scope),
                'method' => $method,
                'bank_name' => trim((string) $validated['bank_name']),
                'account_name' => trim((string) $validated['account_name']),
                'account_number' => trim((string) $validated['account_number']),
                'branch_name' => $this->nullableTrim($validated['branch_name'] ?? null),
                'swift_code' => $this->nullableUpperTrim($validated['swift_code'] ?? null),
                'instructions' => $this->nullableTrim($validated['instructions'] ?? null),
                'is_active' => $isActive,
                'is_primary' => $isPrimary,
                'sort_order' => (int) ($validated['sort_order'] ?? $account->sort_order),
                'updated_by_user_id' => $user->id,
            ]);

            $this->auditService->log(
                action: 'receiving_payment_account.updated',
                auditable: $account,
                oldValues: $oldValues,
                newValues: $account->fresh()?->only([
                    'bank_name',
                    'account_name',
                    'account_number',
                    'branch_name',
                    'swift_code',
                    'instructions',
                    'is_active',
                    'is_primary',
                    'sort_order',
                ]),
                reason: 'Updated official platform escrow receiving account.',
                userId: $user->id,
            );
        });

        return redirect()
            ->route('admin.payments.accounts.index')
            ->with('success', __('Official escrow account ":bank" updated.', ['bank' => trim((string) $validated['bank_name'])]));
    }

    public function toggle(Request $request, string $uuid): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageAccounts($user)) {
            abort(403, __('Finance officer or administrator access required to toggle official escrow accounts.'));
        }

        $account = ReceivingPaymentAccount::query()->where('uuid', $uuid)->firstOrFail();

        $newActive = DB::transaction(function () use ($account, $user): bool {
            $oldValues = $account->only(['is_active', 'is_primary']);
            $nextActive = ! $account->is_active;
            $nextPrimary = $nextActive ? (bool) $account->is_primary : false;

            $account->update([
                'is_active' => $nextActive,
                'is_primary' => $nextPrimary,
                'updated_by_user_id' => $user->id,
            ]);

            if (! $nextActive && $oldValues['is_primary']) {
                $replacement = ReceivingPaymentAccount::query()
                    ->where('method', $account->method)
                    ->where('is_active', true)
                    ->whereKeyNot($account->id)
                    ->ordered()
                    ->first();

                if ($replacement) {
                    $replacement->update([
                        'is_primary' => true,
                        'updated_by_user_id' => $user->id,
                    ]);
                }
            }

            $this->auditService->log(
                action: 'receiving_payment_account.toggled',
                auditable: $account,
                oldValues: $oldValues,
                newValues: ['is_active' => $nextActive, 'is_primary' => $nextPrimary],
                reason: $nextActive ? 'Activated official escrow account for checkout.' : 'Deactivated official escrow account from checkout.',
                userId: $user->id,
            );

            return $nextActive;
        });

        return redirect()
            ->route('admin.payments.accounts.index')
            ->with('success', $newActive
                ? __('Account ":bank" is now active on customer checkout.', ['bank' => $account->bank_name])
                : __('Account ":bank" has been deactivated from customer checkout.', ['bank' => $account->bank_name]));
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageAccounts($user)) {
            abort(403, __('Finance officer or administrator access required to delete official escrow accounts.'));
        }

        $account = ReceivingPaymentAccount::query()->where('uuid', $uuid)->firstOrFail();
        $bankName = $account->bank_name;

        DB::transaction(function () use ($account, $user): void {
            $wasPrimary = (bool) $account->is_primary;
            $method = $account->method;
            $oldValues = $account->only([
                'uuid',
                'bank_name',
                'account_name',
                'account_number',
                'branch_name',
                'swift_code',
                'is_active',
                'is_primary',
            ]);

            $this->auditService->log(
                action: 'receiving_payment_account.deleted',
                auditable: $account,
                oldValues: $oldValues,
                newValues: null,
                reason: 'Removed official platform escrow receiving account.',
                userId: $user->id,
            );

            $account->delete();

            if ($wasPrimary) {
                $replacement = ReceivingPaymentAccount::query()
                    ->where('method', $method)
                    ->where('is_active', true)
                    ->ordered()
                    ->first();

                if ($replacement) {
                    $replacement->update([
                        'is_primary' => true,
                        'updated_by_user_id' => $user->id,
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.payments.accounts.index')
            ->with('success', __('Official escrow account ":bank" deleted.', ['bank' => $bankName]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAccount(Request $request): array
    {
        return $request->validate([
            'bank_name' => ['required', 'string', 'max:140'],
            'account_name' => ['required', 'string', 'max:160'],
            'account_number' => ['required', 'string', 'max:80'],
            'branch_name' => ['nullable', 'string', 'max:140'],
            'swift_code' => ['nullable', 'string', 'max:32'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'method' => ['nullable', 'string', 'in:bank_transfer'],
            'account_scope' => ['nullable', 'string', 'in:platform_escrow'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'is_primary' => ['nullable', 'boolean'],
        ]);
    }

    private function canManageAccounts(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasRole('finance_officer')
            || $user->hasRole('finance_manager')
            || $user->hasPermission('payment.reconcile')
            || $user->hasPermission('payouts.approve')
            || $user->hasPermission('payouts.prepare');
    }

    private function nullableTrim(?string $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }

    private function nullableUpperTrim(?string $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? mb_strtoupper($trimmed) : null;
    }
}
