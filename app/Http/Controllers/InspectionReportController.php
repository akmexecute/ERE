<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\ProfessionalServices\Actions\SignAndStoreInspectionReportAction;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use App\Domains\ProfessionalServices\Models\PropertyInspectionReport;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class InspectionReportController extends Controller
{
    public function create(ProfessionalServiceBooking $booking, Request $request): View
    {
        $user = $request->user();
        $isProf = $booking->professionalProfile && $booking->professionalProfile->user_id === $user->id;
        $isSuperAdmin = method_exists($user, 'hasRole') && $user->hasRole('super_admin');

        if (! $isProf && ! $isSuperAdmin) {
            abort(403, 'Only the assigned professional inspector can create an inspection report.');
        }

        return view('services.inspections.create', [
            'booking' => $booking,
            'property' => $booking->property,
        ]);
    }

    public function store(
        Request $request,
        ProfessionalServiceBooking $booking,
        SignAndStoreInspectionReportAction $action
    ): Response {
        $validated = $request->validate([
            'structural_score' => 'required|numeric|min:0|max:100',
            'electrical_score' => 'required|numeric|min:0|max:100',
            'plumbing_score' => 'required|numeric|min:0|max:100',
            'roof_score' => 'required|numeric|min:0|max:100',
            'estimated_repair_cost_etb' => 'nullable|numeric|min:0',
            'checklist_findings' => 'nullable|array',
            'professional_notes' => 'nullable|string',
        ]);

        $report = $action->execute($request->user(), [
            'property_id' => $booking->property_id,
            'professional_service_booking_id' => $booking->id,
            'structural_score' => $validated['structural_score'],
            'electrical_score' => $validated['electrical_score'],
            'plumbing_score' => $validated['plumbing_score'],
            'roof_score' => $validated['roof_score'],
            'estimated_repair_cost_etb' => $validated['estimated_repair_cost_etb'] ?? 0.00,
            'checklist_findings_json' => $validated['checklist_findings'] ?? [],
            'professional_notes' => $validated['professional_notes'] ?? null,
        ]);

        return redirect()->route('services.inspections.show', $report->report_code)
            ->with('success', 'Structured property inspection report signed and securely archived in Private Vault.');
    }

    public function show(string $code, Request $request): View
    {
        $report = PropertyInspectionReport::query()
            ->where('report_code', $code)
            ->with(['property', 'inspector', 'signedDocument.versions', 'serviceBooking.client'])
            ->firstOrFail();

        $user = $request->user();
        $isClient = $user && $report->serviceBooking && $report->serviceBooking->client_user_id === $user->id;
        $isInspector = $user && $report->inspector_user_id === $user->id;
        $isPropertyOwner = $user && $report->property && $report->property->owner_id === $user->id;
        $isSuperAdmin = $user && method_exists($user, 'hasRole') && $user->hasRole('super_admin');

        // Section 5.6: Enforce authorization before every private document access
        if (! $isClient && ! $isInspector && ! $isPropertyOwner && ! $isSuperAdmin) {
            abort(403, 'Unauthorized access to private inspection report.');
        }

        $signedUrl = null;
        $latestVersion = $report->signedDocument?->versions?->first();
        if ($latestVersion && method_exists($latestVersion, 'generateTemporarySignedUrl')) {
            $signedUrl = $latestVersion->generateTemporarySignedUrl(5);
        }

        return view('services.inspections.show', [
            'report' => $report,
            'signedUrl' => $signedUrl,
        ]);
    }
}
