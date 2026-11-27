<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Experience\Actions\CreateExperienceAction;
use App\Domains\Experience\Actions\CreateExperienceSlotAction;
use App\Domains\Experience\Actions\UpdateExperienceAction;
use App\Domains\Experience\Models\TourismExperience;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class HostExperienceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $experiences = TourismExperience::query()
            ->where('host_user_id', $user->id)
            ->withCount('slots')
            ->withCount('bookings')
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('host.experiences.index', [
            'experiences' => $experiences,
        ]);
    }

    public function create(): View
    {
        return view('host.experiences.create');
    }

    public function store(Request $request, CreateExperienceAction $action): Response
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'city' => 'required|string|max:100',
            'subcity' => 'nullable|string|max:100',
            'title_en' => 'required|string|max:255',
            'title_am' => 'nullable|string|max:255',
            'title_om' => 'nullable|string|max:255',
            'description_en' => 'required|string',
            'description_am' => 'nullable|string',
            'description_om' => 'nullable|string',
            'duration_hours' => 'required|numeric|min:0.5',
            'max_participants_per_slot' => 'required|integer|min:1',
            'price_per_person_etb' => 'required|numeric|min:0',
            'languages_offered' => 'nullable|array',
            'included_items' => 'nullable|array',
            'featured_image_path' => 'nullable|string',
        ]);

        $experience = $action->execute($request->user(), array_merge($validated, [
            'title_am' => $validated['title_am'] ?? $validated['title_en'],
            'title_om' => $validated['title_om'] ?? $validated['title_en'],
            'description_am' => $validated['description_am'] ?? $validated['description_en'],
            'description_om' => $validated['description_om'] ?? $validated['description_en'],
        ]));

        return redirect()->route('host.experiences.index')
            ->with('success', 'Experience created as draft. Submit for approval when ready.');
    }

    public function edit(TourismExperience $experience, Request $request): View
    {
        $user = $request->user();
        if ($experience->host_user_id !== $user->id && ! $user->hasRole('super_admin')) {
            abort(403);
        }

        $experience->load('slots');

        return view('host.experiences.edit', [
            'experience' => $experience,
        ]);
    }

    public function update(Request $request, TourismExperience $experience, UpdateExperienceAction $action): Response
    {
        $validated = $request->validate([
            'category' => 'sometimes|string',
            'city' => 'sometimes|string|max:100',
            'subcity' => 'nullable|string|max:100',
            'title_en' => 'sometimes|string|max:255',
            'title_am' => 'nullable|string|max:255',
            'title_om' => 'nullable|string|max:255',
            'description_en' => 'sometimes|string',
            'description_am' => 'nullable|string',
            'description_om' => 'nullable|string',
            'duration_hours' => 'sometimes|numeric|min:0.5',
            'max_participants_per_slot' => 'sometimes|integer|min:1',
            'price_per_person_etb' => 'sometimes|numeric|min:0',
            'languages_offered' => 'nullable|array',
            'included_items' => 'nullable|array',
            'status' => 'sometimes|string',
        ]);

        $action->execute($experience, $request->user(), $validated);

        return redirect()->route('host.experiences.edit', $experience)
            ->with('success', 'Experience updated successfully.');
    }

    public function storeSlot(Request $request, TourismExperience $experience, CreateExperienceSlotAction $action): Response
    {
        $validated = $request->validate([
            'slot_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'max_capacity' => 'nullable|integer|min:1',
        ]);

        $action->execute($experience, $request->user(), $validated);

        return redirect()->route('host.experiences.edit', $experience)
            ->with('success', 'Time slot added successfully.');
    }
}
