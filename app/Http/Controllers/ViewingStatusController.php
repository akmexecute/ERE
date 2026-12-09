<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Api\v1\ViewingSchedulerController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ViewingStatusController extends Controller
{
    /**
     * Update a viewing appointment status via standard web form and redirect back with feedback.
     */
    public function __invoke(Request $request, int $id, ViewingSchedulerController $apiController): RedirectResponse
    {
        $response = $apiController->updateStatus($request, $id);
        $data = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return back()->with('error', (string) ($data['message'] ?? 'Unable to update viewing status.'));
        }

        return back()->with('status', (string) ($data['message'] ?? 'Viewing status updated.'));
    }
}
