<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Company\Models\Company;
use App\Domains\Document\Actions\GenerateDocumentSignedUrlAction;
use App\Domains\Document\Models\Document;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\Verification\Actions\ReviewVerificationRequestAction;
use App\Domains\Verification\Enums\VerificationLevel;
use App\Domains\Verification\Models\Verification;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

final class VerificationController extends Controller
{
    /**
     * Allowed verification trust badges supported by ReviewVerificationRequestAction.
     *
     * @return array<string, string>
     */
    private const array BADGE_OPTIONS = [
        '' => 'Automatic (no explicit badge override)',
        'documents_submitted' => 'Documents Submitted',
        'verified_seller' => 'Verified Identity / Seller',
        'verified_company' => 'Verified Company',
        'verified_developer' => 'Verified Developer',
        'professionally_reviewed' => 'Professionally Reviewed',
        'transaction_ready' => 'Transaction Ready',
    ];

    /**
     * Display the Identity & Compliance Verification Officer Queue.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeQueueAccess($request->user());

        $statusFilter = (string) $request->query('status', 'pending');
        $allowedStatuses = ['pending', 'under_review', 'more_info_required', 'approved', 'rejected', 'all'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'pending';
        }

        $typeFilter = (string) $request->query('type', 'all');
        $typeMap = [
            'user' => User::class,
            'property' => Property::class,
            'company' => Company::class,
        ];

        $search = trim((string) $request->query('search', ''));

        $countsRaw = Verification::query()
            ->when(isset($typeMap[$typeFilter]), fn ($q) => $q->where('verifiable_type', $typeMap[$typeFilter]))
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = [
            'pending' => (int) ($countsRaw['pending'] ?? 0),
            'under_review' => (int) ($countsRaw['under_review'] ?? 0),
            'more_info_required' => (int) ($countsRaw['more_info_required'] ?? 0),
            'approved' => (int) ($countsRaw['approved'] ?? 0),
            'rejected' => (int) ($countsRaw['rejected'] ?? 0),
        ];
        $statusCounts['all'] = array_sum($statusCounts);

        $verifications = Verification::query()
            ->with(['requester', 'reviewer', 'verifiable', 'documents.document', 'documents.version'])
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->when(isset($typeMap[$typeFilter]), fn ($q) => $q->where('verifiable_type', $typeMap[$typeFilter]))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($q) use ($like): void {
                    $q->where('verification_reference', 'like', $like)
                        ->orWhere('uuid', 'like', $like)
                        ->orWhere('evidence_type', 'like', $like)
                        ->orWhereHas('requester', function ($rq) use ($like): void {
                            $rq->where('name', 'like', $like)
                                ->orWhere('phone', 'like', $like)
                                ->orWhere('email', 'like', $like)
                                ->orWhere('national_id_number', 'like', $like);
                        })
                        ->orWhereHasMorph('verifiable', [User::class], function ($uq) use ($like): void {
                            $uq->where('name', 'like', $like)
                                ->orWhere('phone', 'like', $like)
                                ->orWhere('national_id_number', 'like', $like);
                        })
                        ->orWhereHasMorph('verifiable', [Property::class], function ($pq) use ($like): void {
                            $pq->where('title_en', 'like', $like)
                                ->orWhere('property_code', 'like', $like);
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'status_counts' => $statusCounts,
                'verifications' => $verifications,
            ]);
        }

        return view('admin.verifications.index', [
            'verifications' => $verifications,
            'statusCounts' => $statusCounts,
            'currentStatus' => $statusFilter,
            'currentType' => $typeFilter,
            'search' => $search,
        ]);
    }

    /**
     * Inspect an individual verification submission along with short-lived signed vault previews.
     */
    public function show(string $uuid, Request $request, GenerateDocumentSignedUrlAction $signedUrlAction): View|JsonResponse
    {
        $officer = $request->user();
        $this->authorizeQueueAccess($officer);

        $verification = Verification::query()
            ->with([
                'requester',
                'reviewer',
                'verifiable',
                'documents.document.versions',
                'documents.version',
                'reviews.officer',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $evidenceDocuments = $this->resolveEvidenceDocuments($verification, $officer, $signedUrlAction, $request);

        $canApprove = $officer->hasRole('super_admin')
            || $officer->hasPermission('verification.approve')
            || $officer->hasAnyRole(['platform_admin', 'verification_officer']);

        $isSelfSubmission = (int) $verification->requested_by_user_id === (int) $officer->id
            || ($verification->verifiable_type === User::class && (int) $verification->verifiable_id === (int) $officer->id);

        $approvedValue = (int) ($verification->approved_level?->value ?? 0);
        $defaultLevel = max(1, $approvedValue > 0 ? $approvedValue : (int) ($verification->requested_level ?: 1));

        if ($request->wantsJson()) {
            return response()->json([
                'verification' => $verification,
                'evidence_documents' => $evidenceDocuments,
                'can_approve' => $canApprove && ! $isSelfSubmission,
            ]);
        }

        return view('admin.verifications.show', [
            'verification' => $verification,
            'evidenceDocuments' => $evidenceDocuments,
            'verificationLevels' => VerificationLevel::cases(),
            'badgeOptions' => self::BADGE_OPTIONS,
            'defaultLevel' => $defaultLevel,
            'canApprove' => $canApprove,
            'isSelfSubmission' => $isSelfSubmission,
        ]);
    }

    /**
     * Execute officer decision (approve, reject, more_info_required, under_review).
     */
    public function review(string $uuid, Request $request, ReviewVerificationRequestAction $reviewAction): RedirectResponse|JsonResponse
    {
        $officer = $request->user();
        $this->authorizeQueueAccess($officer);

        $verification = Verification::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected,more_info_required,under_review'],
            'granted_level' => ['nullable', 'integer', 'min:0', 'max:5'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'badge_code' => ['nullable', 'string', 'max:64'],
            'internal_officer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $decision = (string) $validated['decision'];
        $rawLevel = (int) ($validated['granted_level'] ?? ($decision === 'approved' ? max(1, (int) $verification->requested_level) : 0));
        $grantedLevel = VerificationLevel::tryFrom($rawLevel) ?? VerificationLevel::Unverified;

        $badgeCode = ! empty($validated['badge_code']) ? (string) $validated['badge_code'] : null;

        $reviewAction->execute(
            officer: $officer,
            verificationId: $verification->id,
            decision: $decision,
            grantedLevel: $grantedLevel,
            reason: trim((string) ($validated['reason'] ?? '')),
            badgeCode: $badgeCode,
        );

        if ($request->filled('internal_officer_notes')) {
            $verification->update([
                'internal_officer_notes' => trim((string) $validated['internal_officer_notes']),
            ]);
        }

        $statusLabel = match ($decision) {
            'approved' => 'Verification approved and trust level granted.',
            'rejected' => 'Verification request rejected with documented reason.',
            'more_info_required' => 'Additional verification information requested from applicant.',
            default => 'Verification marked as under active officer review.',
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $statusLabel,
                'verification' => $verification->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.verifications.show', $verification->uuid)
            ->with('status', $statusLabel);
    }

    private function authorizeQueueAccess(?User $user): void
    {
        if (! $user) {
            abort(403, 'Authentication required.');
        }

        if (
            $user->hasRole('super_admin')
            || $user->hasAnyRole(['platform_admin', 'verification_officer'])
            || $user->hasAnyPermission(['verification.review', 'verification.approve', 'verification.reject'])
        ) {
            return;
        }

        abort(403, 'You are not authorized to access the identity verification workbench.');
    }

    /**
     * Collect vault documents linked directly to the verification record or target User Fayda IDs,
     * generating short-lived signed inline preview & download URLs with full access audit logging.
     *
     * @return Collection<int, array{
     *     label: string,
     *     document: Document,
     *     original_filename: string,
     *     mime_type: string,
     *     is_image: bool,
     *     is_pdf: bool,
     *     is_verified: bool,
     *     preview_url: string|null,
     *     download_url: string|null,
     *     access_error: string|null
     * }>
     */
    private function resolveEvidenceDocuments(
        Verification $verification,
        User $officer,
        GenerateDocumentSignedUrlAction $signedUrlAction,
        Request $request
    ): Collection {
        $items = collect();
        $seenDocumentIds = [];

        $appendDocument = function (Document $document, string $label, bool $isVerified, ?int $versionNumber = null) use (
            &$items,
            &$seenDocumentIds,
            $officer,
            $signedUrlAction,
            $request
        ): void {
            if (isset($seenDocumentIds[$document->id])) {
                return;
            }
            $seenDocumentIds[$document->id] = true;

            $previewUrl = null;
            $downloadUrl = null;
            $mimeType = 'application/octet-stream';
            $filename = $document->title ?: 'Document';
            $accessError = null;

            try {
                $inlineData = $signedUrlAction->execute(
                    requester: $officer,
                    document: $document,
                    versionNumber: $versionNumber,
                    ipAddress: $request->ip(),
                    userAgent: $request->userAgent(),
                    inline: true,
                );
                $previewUrl = $inlineData['url'];
                $mimeType = $inlineData['mime_type'];
                $filename = $inlineData['original_filename'];

                $targetVersion = $document->versions()
                    ->where('version_number', $inlineData['version_number'])
                    ->first();
                $downloadUrl = $targetVersion?->generateTemporarySignedUrl(minutes: 5, inline: false) ?? $previewUrl;
            } catch (Throwable $e) {
                $accessError = $e->getMessage();
            }

            $items->push([
                'label' => $label,
                'document' => $document,
                'original_filename' => $filename,
                'mime_type' => $mimeType,
                'is_image' => str_starts_with(strtolower($mimeType), 'image/'),
                'is_pdf' => strtolower($mimeType) === 'application/pdf',
                'is_verified' => $isVerified,
                'preview_url' => $previewUrl,
                'download_url' => $downloadUrl,
                'access_error' => $accessError,
            ]);
        };

        foreach ($verification->documents as $verDoc) {
            if ($verDoc->document) {
                $typeCode = strtoupper((string) $verDoc->document->document_type_code);
                $friendlyLabel = match ($typeCode) {
                    'NATIONAL_ID_FRONT' => $verDoc->document->title ?: 'National ID / Fayda — Front Side',
                    'NATIONAL_ID_BACK' => $verDoc->document->title ?: 'National ID / Fayda — Back Side',
                    'TITLE_DEED' => $verDoc->document->title ?: 'Title Deed Vault Document',
                    'PHYSICAL_INSPECTION_PHOTO' => $verDoc->document->title ?: 'Physical Inspection Property Photo',
                    'TRADE_LICENSE' => $verDoc->document->title ?: 'Trade License Document',
                    'TIN_CERTIFICATE' => $verDoc->document->title ?: 'TIN Certificate Document',
                    default => $verDoc->document->title ?: str_replace('_', ' ', $typeCode),
                };

                $appendDocument(
                    document: $verDoc->document,
                    label: $friendlyLabel,
                    isVerified: (bool) $verDoc->is_verified,
                    versionNumber: $verDoc->version?->version_number,
                );
            }
        }

        // Also surface User ID front/back documents on identity-tier (Level 1-2) reviews
        $verifiable = $verification->verifiable;
        if ($verifiable instanceof User && (int) $verification->requested_level <= 2) {
            $verifiable->loadMissing(['idFrontDocument.versions', 'idBackDocument.versions']);
            if ($verifiable->idFrontDocument) {
                $appendDocument($verifiable->idFrontDocument, 'National ID / Fayda — Front Side (Profile)', $verification->status === 'approved');
            }
            if ($verifiable->idBackDocument) {
                $appendDocument($verifiable->idBackDocument, 'National ID / Fayda — Back Side (Profile)', $verification->status === 'approved');
            }
        }

        return $items;
    }
}
