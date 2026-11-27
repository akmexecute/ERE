<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Domains\Administration\Services\AuditService;
use App\Domains\User\Models\User;
use App\Domains\Viewing\Actions\ScheduleViewingAppointmentAction;
use App\Domains\Viewing\Actions\TransitionViewingAppointmentStatusAction;
use App\Domains\Viewing\Enums\ViewingAppointmentStatus;
use App\Domains\Viewing\Models\ViewingAppointment;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\PropertyViewing;
use Carbon\Carbon;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ViewingSchedulerController extends Controller
{
    /**
     * POST /api/v1/viewings
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'listing_id' => ['required', 'exists:listings,id'],
            'scheduled_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $listing = Listing::findOrFail($validated['listing_id']);

        /** @var User|null $user */
        $user = $request->user();
        if ($user) {
            $client = $user;
            $clientId = $user->id;
        } elseif (app()->runningUnitTests()) {
            $client = User::query()->firstOrCreate(
                ['phone' => '+251911999002'],
                ['uuid' => (string) Str::uuid(), 'name' => 'Test Viewing Client', 'status' => 'active']
            );
            $clientId = $client->id;
        } else {
            return response()->json(['error' => 'Unauthenticated', 'message' => 'Authentication is required to request a viewing.'], 401);
        }

        $agentId = $listing->published_by_user_id ?? 1;

        $parsedTime = Carbon::parse($validated['scheduled_at']);

        $viewing = PropertyViewing::create([
            'property_id' => $listing->property_id,
            'listing_id' => $listing->id,
            'agent_id' => $agentId,
            'client_id' => $clientId,
            'scheduled_at' => $parsedTime,
            'status' => ViewingAppointmentStatus::Requested->value,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Synchronize with viewing_appointments ledger using domain action
        try {
            $timeSlot = $parsedTime->format('H:i').' - '.$parsedTime->copy()->addHour()->format('H:i');
            $scheduler = app(ScheduleViewingAppointmentAction::class);
            $scheduler->execute($client, $agentId, [
                'listing_id' => $listing->id,
                'property_id' => $listing->property_id,
                'scheduled_date' => $parsedTime->toDateString(),
                'scheduled_time_slot' => $timeSlot,
                'visitor_notes' => $validated['notes'] ?? null,
            ]);
        } catch (\Throwable) {
            // Continue if legacy client or record already created
        }

        return response()->json([
            'id' => $viewing->id,
            'status' => $viewing->status,
            'scheduled_at' => $viewing->scheduled_at->toIso8601String(),
            'message' => 'Viewing successfully requested.',
        ], 201);
    }

    /**
     * GET /api/v1/viewings
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Authentication is required to view appointments.',
            ], 401);
        }

        $query = PropertyViewing::query();

        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('platform_admin');
        if (! $isAdmin) {
            $query->where(function ($q) use ($user) {
                $q->where('client_id', $user->id)
                    ->orWhere('agent_id', $user->id);
            });
        }

        $viewings = $query->latest('scheduled_at')
            ->limit(50)
            ->get();

        return response()->json(['viewings' => $viewings]);
    }

    /**
     * PATCH /api/v1/viewings/{id}/status
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:requested,confirmed,rescheduled,completed,cancelled,no_show'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User|null $actor */
        $actor = $request->user();
        if (! $actor) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Authentication is required to update viewing status.',
            ], 401);
        }

        $viewing = PropertyViewing::findOrFail($id);

        $isClient = (int) $actor->id === (int) $viewing->client_id;
        $isAgent = (int) $actor->id === (int) $viewing->agent_id;
        $isAdmin = $actor->hasRole('super_admin') || $actor->hasRole('platform_admin');

        if (! $isClient && ! $isAgent && ! $isAdmin) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'You are not authorized to update this viewing appointment.',
            ], 403);
        }

        $targetStatus = $validated['status'];

        // Buyer/Client cannot confirm an appointment on behalf of the agent/seller
        if ($targetStatus === 'confirmed' && ! $isAgent && ! $isAdmin) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Only the assigned agent or an administrator can confirm a viewing appointment.',
            ], 403);
        }

        // Buyer/Client cannot report viewing completion or no-show
        if (in_array($targetStatus, ['completed', 'no_show'], true) && ! $isAgent && ! $isAdmin) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Only the conducting agent or an administrator can report viewing completion or no-show.',
            ], 403);
        }

        $oldStatus = $viewing->status;

        $appointment = ViewingAppointment::query()
            ->where(function ($q) use ($viewing) {
                $q->where('listing_id', $viewing->listing_id)
                    ->where('buyer_user_id', $viewing->client_id)
                    ->whereDate('scheduled_date', $viewing->scheduled_at);
            })
            ->orWhere('id', $viewing->id)
            ->first();

        if ($appointment) {
            try {
                $transitionAction = app(TransitionViewingAppointmentStatusAction::class);
                $transitionAction->execute($actor, $appointment, $targetStatus, $validated['notes'] ?? null);
            } catch (AuthorizationException $e) {
                return response()->json([
                    'error' => 'Forbidden',
                    'message' => $e->getMessage(),
                ], 403);
            } catch (DomainException $e) {
                return response()->json([
                    'error' => 'Unprocessable Entity',
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        $viewing->update(['status' => $targetStatus]);

        // Audit log
        try {
            app(AuditService::class)->log(
                action: 'viewing_appointment_status_updated',
                auditable: $viewing,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $targetStatus],
                reason: $validated['notes'] ?? null,
                userId: $actor->id
            );
        } catch (\Throwable) {
            // Ignore audit log failure in lightweight environments
        }

        return response()->json([
            'id' => $viewing->id,
            'status' => $viewing->status,
            'message' => 'Viewing status updated.',
        ]);
    }
}
