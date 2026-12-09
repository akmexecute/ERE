<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Booking\Models\Booking;
use App\Domains\Cleaning\Actions\TransitionCleaningTaskAction;
use App\Domains\Cleaning\Enums\CleaningTaskStatus;
use App\Domains\Cleaning\Models\Cleaner;
use App\Domains\Cleaning\Models\CleaningTask;
use App\Domains\Dispute\Actions\ReleaseSecurityDepositAction;
use App\Domains\Dispute\Actions\SettleSecurityDepositClaimAction;
use App\Domains\Dispute\Models\DamageClaim;
use App\Domains\Dispute\Models\Dispute;
use App\Domains\Dispute\Models\SecurityDeposit;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Host\Models\Host;
use App\Domains\Host\Services\HostDashboardKpiCalculator;
use App\Domains\Review\Actions\EvaluateTwoWayReviewSubmissionAction;
use App\Domains\Review\Models\StayReview;
use App\Domains\Stay\Models\StayListingProfile;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

final class HostDashboardController extends Controller
{
    /**
     * Show the Host Management, Housekeeping & Revenue Dashboard backed by real database records.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('platform_admin');
        $availableHosts = $isAdmin
            ? Host::query()->with(['user:id,name'])->withCount('stayProfiles')->orderBy('id')->get()
            : collect();

        if ($isAdmin && $request->filled('host_id')) {
            $host = Host::query()->find($request->integer('host_id'));
        } else {
            $host = Host::query()->where('user_id', $user->id)->first();
        }

        if (! $host && ! $isAdmin) {
            abort(403, 'Access denied. You do not have an active short-stay host profile.');
        }

        $rawStart = $request->query('start_date');
        $rawEnd = $request->query('end_date');
        $startDate = is_string($rawStart) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) === 1 ? $rawStart : null;
        $endDate = is_string($rawEnd) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) === 1 ? $rawEnd : null;

        if ($host) {
            $host->loadMissing('user:id,name');
            $kpis = HostDashboardKpiCalculator::computeFromDatabase($host, $startDate, $endDate);
            $preferences = HostDashboardKpiCalculator::getPreferences($host);

            $cleaningTasksQuery = CleaningTask::query()
                ->where('host_id', $host->id)
                ->with(['cleaner', 'accommodationUnit', 'property', 'booking.guest'])
                ->latest('scheduled_date')
                ->limit(25)
                ->get();

            $cleaningTasks = $cleaningTasksQuery->map(fn (CleaningTask $t): array => [
                'id' => $t->task_code,
                'uuid' => $t->uuid,
                'unit' => $t->accommodationUnit?->unit_number_or_code
                    ? ($t->accommodationUnit->unit_number_or_code.' — '.($t->property?->title_en ?? 'Stay Unit'))
                    : ($t->property?->title_en ?? 'Unit #'.$t->accommodation_unit_id),
                'booking_code' => $t->booking?->booking_code,
                'booking_uuid' => $t->booking?->uuid,
                'guest_name' => $t->booking?->guest?->name,
                'scheduled_date' => $t->scheduled_date?->format('M d, Y') ?? 'Unscheduled',
                'cleaner' => $t->cleaner?->name ?? 'Unassigned',
                'cleaner_id' => $t->cleaner_id,
                'checkout_time' => $t->booking?->checked_out_at?->format('M d, H:i')
                    ?? ($t->booking?->check_out_date ? CarbonImmutable::parse($t->booking->check_out_date)->format('M d') : 'Scheduled'),
                'status' => $t->status->value,
                'checklist' => $t->checklist_json ?: ['Linens replaced', 'Towels restocked', 'Kitchen sanitised', 'Generator inspected'],
            ])->values()->all();

            $cleaners = Cleaner::query()
                ->where('host_id', $host->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $bookings = Booking::query()
                ->where('host_id', $host->id)
                ->with([
                    'property:id,title_en,property_code',
                    'unit:id,unit_number_or_code,status',
                    'guest:id,name,phone',
                    'checkIn',
                    'checkOut',
                    'securityDeposit.damageClaims',
                    'reviews',
                ])
                ->latest('check_in_date')
                ->limit(25)
                ->get();

            $stayProfiles = StayListingProfile::query()
                ->where('host_id', $host->id)
                ->with([
                    'property.city:id,name_en',
                    'listing:id,slug,status,listing_code',
                    'unitTypes.units',
                ])
                ->latest()
                ->get();

            $securityDeposits = SecurityDeposit::query()
                ->where('host_id', $host->id)
                ->with(['booking.property:id,title_en', 'guest:id,name', 'damageClaims'])
                ->latest()
                ->limit(15)
                ->get();

            $damageClaims = DamageClaim::query()
                ->where('host_id', $host->id)
                ->with(['booking.guest:id,name', 'booking.property:id,title_en', 'securityDeposit', 'dispute'])
                ->latest()
                ->limit(15)
                ->get();

            $disputes = Dispute::query()
                ->where(function ($query) use ($host): void {
                    $query->where('against_user_id', $host->user_id)
                        ->orWhereHas('damageClaim', fn ($cq) => $cq->where('host_id', $host->id));
                })
                ->with(['booking.property:id,title_en', 'openedBy:id,name', 'damageClaim'])
                ->latest()
                ->limit(15)
                ->get();

            $stayReviews = StayReview::query()
                ->where('host_id', $host->id)
                ->with(['booking:id,uuid,booking_code', 'property:id,title_en', 'reviewer:id,name', 'reviewee:id,name'])
                ->latest()
                ->limit(20)
                ->get();

            $payouts = HostPayout::query()
                ->where('host_id', $host->id)
                ->with(['booking:id,booking_code,uuid'])
                ->latest()
                ->limit(10)
                ->get();

            $now = CarbonImmutable::now();
            $claimEligibleBookings = $bookings->filter(function (Booking $booking) use ($now): bool {
                $checkedOutAt = $booking->checkOut?->checked_out_at ?? $booking->checked_out_at;
                if (! $checkedOutAt) {
                    return false;
                }

                $withinWindow = $now->lessThanOrEqualTo(CarbonImmutable::parse($checkedOutAt)->addHours(48));
                $heldAmount = $booking->securityDeposit
                    ? (float) $booking->securityDeposit->held_amount_etb
                    : (float) $booking->security_deposit_etb;
                $deducted = $booking->securityDeposit ? (float) $booking->securityDeposit->deducted_amount_etb : 0.0;

                return $withinWindow && max(0.0, $heldAmount - $deducted) > 0;
            })->values();

            $reviewEligibleBookings = $bookings->filter(function (Booking $booking) use ($now): bool {
                $checkedOutAt = $booking->checkOut?->checked_out_at ?? $booking->checked_out_at;
                if (! $checkedOutAt) {
                    return false;
                }

                $withinWindow = $now->lessThanOrEqualTo(CarbonImmutable::parse($checkedOutAt)->addDays(14));
                $alreadyReviewed = $booking->reviews->contains('direction', 'host_to_guest');

                return $withinWindow && ! $alreadyReviewed;
            })->values();
        } else {
            $kpis = HostDashboardKpiCalculator::emptyMetrics();
            $preferences = HostDashboardKpiCalculator::defaultPreferences();
            $cleaningTasks = [];
            $cleaners = collect();
            $bookings = collect();
            $stayProfiles = collect();
            $securityDeposits = collect();
            $damageClaims = collect();
            $disputes = collect();
            $stayReviews = collect();
            $payouts = collect();
            $claimEligibleBookings = collect();
            $reviewEligibleBookings = collect();
        }

        $availableCards = HostDashboardKpiCalculator::CARD_KEYS;

        return view('host.dashboard', compact(
            'kpis',
            'cleaningTasks',
            'cleaners',
            'bookings',
            'stayProfiles',
            'securityDeposits',
            'damageClaims',
            'disputes',
            'stayReviews',
            'payouts',
            'claimEligibleBookings',
            'reviewEligibleBookings',
            'preferences',
            'availableCards',
            'host',
            'isAdmin',
            'availableHosts',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Update host-controlled KPI card visibility preferences (SRS Section 55 & Section 7.6).
     */
    public function updatePreferences(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('platform_admin');
        if ($isAdmin && $request->filled('host_id')) {
            $host = Host::query()->find($request->integer('host_id'));
        } else {
            $host = Host::query()->where('user_id', $user->id)->first();
        }

        if (! $host) {
            abort(403, 'Access denied. You do not have an active short-stay host profile.');
        }

        if ($request->boolean('reset')) {
            $prefs = HostDashboardKpiCalculator::resetPreferences($host);
        } else {
            $cardInput = $request->input('cards', []);
            $prefs = HostDashboardKpiCalculator::savePreferences($host, (array) $cardInput);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'preferences' => $prefs,
            ]);
        }

        return redirect()->back()->with('success', 'Dashboard KPI card visibility updated successfully.');
    }

    /**
     * Release a held security deposit back to the guest when eligible (SRS Section 66).
     */
    public function releaseDeposit(
        string $uuid,
        Request $request,
        ReleaseSecurityDepositAction $action
    ): RedirectResponse|JsonResponse {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $deposit = SecurityDeposit::query()
            ->where('uuid', $uuid)
            ->with(['host', 'booking.property'])
            ->firstOrFail();

        $isHostOwner = (int) $deposit->host?->user_id === (int) $user->id
            || (int) $deposit->booking?->property?->owner_id === (int) $user->id;
        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('platform_admin');

        if (! $isHostOwner && ! $isAdmin) {
            abort(403, 'You are not authorized to release this security deposit.');
        }

        try {
            $released = $action->execute($deposit);
        } catch (InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }

        $message = 'Security deposit released to guest (ETB '.number_format((float) $released->released_to_guest_etb, 2).').';

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'deposit' => $released]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Backend API: Settle Security Deposit & Damage Claim (SRS Sections 66 & 67).
     */
    public function settleDeposit(Request $request, SettleSecurityDepositClaimAction $action): JsonResponse
    {
        $validated = $request->validate([
            'held_deposit_etb' => ['required', 'numeric', 'min:0'],
            'claimed_damage_etb' => ['required', 'numeric', 'min:1'],
            'decision' => ['required', 'string', 'in:accept,dispute'],
            'claim_id' => ['nullable', 'integer'],
            'guest_response_notes' => ['nullable', 'string'],
        ]);

        $claim = null;
        if (! empty($validated['claim_id'])) {
            $claim = DamageClaim::query()->find($validated['claim_id']);
        }

        try {
            $result = $action->execute(
                heldDepositEtb: (float) $validated['held_deposit_etb'],
                claimedDamageEtb: (float) $validated['claimed_damage_etb'],
                guestDecision: $validated['decision'],
                claim: $claim,
                guestUser: $request->user(),
                guestResponseNotes: $validated['guest_response_notes'] ?? null
            );

            return response()->json([
                'success' => true,
                'result' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Backend API: Evaluate Two-Way Review submission and spam filtering (SRS Sections 69, 70, 119).
     */
    public function evaluateReview(Request $request, EvaluateTwoWayReviewSubmissionAction $action): JsonResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'string', 'in:guest_to_host,host_to_guest'],
            'scores' => ['required', 'array'],
            'comment' => ['required', 'string'],
            'counterparty_already_submitted' => ['boolean'],
        ]);

        try {
            $result = $action->execute(
                direction: $validated['direction'],
                scores: $validated['scores'],
                comment: $validated['comment'],
                counterpartyAlreadySubmitted: (bool) ($validated['counterparty_already_submitted'] ?? false)
            );

            return response()->json([
                'success' => true,
                'result' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Backend API & Live Dashboard action: Advance Housekeeping state machine (SRS Section 63).
     */
    public function advanceCleaning(Request $request, TransitionCleaningTaskAction $action): JsonResponse
    {
        $validated = $request->validate([
            'current_status' => ['required', 'string'],
            'task_code' => ['nullable', 'string'],
            'task_uuid' => ['nullable', 'string'],
            'task_id' => ['nullable', 'integer'],
            'cleaner_id' => ['nullable', 'integer'],
            'inspection_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $task = null;
        if (! empty($validated['task_uuid'])) {
            $task = CleaningTask::query()->where('uuid', $validated['task_uuid'])->with(['host', 'property'])->first();
        } elseif (! empty($validated['task_code'])) {
            $task = CleaningTask::query()->where('task_code', $validated['task_code'])->with(['host', 'property'])->first();
        } elseif (! empty($validated['task_id'])) {
            $task = CleaningTask::query()->with(['host', 'property'])->find($validated['task_id']);
        }

        if ($task !== null) {
            $user = $request->user();
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Authentication required.'], 401);
            }

            $isAuthorized = (int) $task->host?->user_id === (int) $user->id
                || (int) $task->property?->owner_id === (int) $user->id
                || $user->hasRole('super_admin')
                || $user->hasRole('platform_admin');

            if (! $isAuthorized) {
                return response()->json(['success' => false, 'message' => 'Unauthorized to modify this cleaning task.'], 403);
            }

            if ($task->status->value === 'ready') {
                return response()->json(['success' => false, 'message' => 'Task is already marked Ready.'], 422);
            }

            $order = [
                CleaningTaskStatus::Pending,
                CleaningTaskStatus::Assigned,
                CleaningTaskStatus::Cleaning,
                CleaningTaskStatus::Inspection,
                CleaningTaskStatus::Ready,
            ];

            $idx = array_search($task->status, $order, true);
            if ($idx === false || $idx >= count($order) - 1) {
                return response()->json(['success' => false, 'message' => 'Cannot advance further'], 422);
            }

            $next = $order[$idx + 1];
            $assignCleanerId = null;
            if (! empty($validated['cleaner_id'])) {
                $cleaner = Cleaner::query()
                    ->where('id', (int) $validated['cleaner_id'])
                    ->where('host_id', $task->host_id)
                    ->first();
                if (! $cleaner) {
                    return response()->json(['success' => false, 'message' => 'Selected cleaner does not belong to this host.'], 422);
                }
                $assignCleanerId = $cleaner->id;
            }

            try {
                $updated = $action->execute(
                    task: $task,
                    user: $user,
                    targetStatus: $next,
                    assignCleanerId: $assignCleanerId,
                    inspectionNotes: $validated['inspection_notes'] ?? null,
                );
            } catch (Throwable $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return response()->json([
                'success' => true,
                'new_status' => $updated->status->value,
                'cleaner' => $updated->cleaner?->name ?? 'Unassigned',
                'can_advance' => $updated->status !== CleaningTaskStatus::Ready,
            ]);
        }

        // Fallback stateless transition helper for API unit contract
        $current = CleaningTaskStatus::tryFrom($validated['current_status']);
        if (! $current) {
            return response()->json(['success' => false, 'message' => 'Invalid status'], 422);
        }

        $order = [
            CleaningTaskStatus::Pending,
            CleaningTaskStatus::Assigned,
            CleaningTaskStatus::Cleaning,
            CleaningTaskStatus::Inspection,
            CleaningTaskStatus::Ready,
        ];

        $idx = array_search($current, $order, true);
        if ($idx !== false && $idx < count($order) - 1) {
            $next = $order[$idx + 1];
            if ($current->canTransitionTo($next)) {
                return response()->json([
                    'success' => true,
                    'new_status' => $next->value,
                    'can_advance' => $next !== CleaningTaskStatus::Ready,
                ]);
            }
        }

        return response()->json(['success' => false, 'message' => 'Cannot advance further'], 422);
    }
}
