<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Enums\Sex;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\TrainingAttendee;
use App\Models\TrainingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    private const MODALITIES = ['presencial', 'virtual', 'mixta'];

    public function index(): Response
    {
        $sessions = TrainingSession::query()
            ->withCount('attendees')
            ->with('creator:id,name')
            ->orderByDesc('session_date')
            ->get();

        return Inertia::render('Trainings/Index', [
            'sessions' => $sessions,
            'modalities' => self::MODALITIES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'session_date' => 'required|date',
            'modality' => ['required', Rule::in(self::MODALITIES)],
            'instructor' => 'nullable|string|max:255',
            'duration_hours' => 'nullable|numeric|min:0|max:999',
            'location' => 'nullable|string|max:255',
        ]);

        $validated['created_by'] = Auth::id();

        $session = TrainingSession::create($validated);

        return redirect()
            ->route('trainings.show', $session)
            ->with('message', 'Capacitación registrada. Ahora captura la lista de asistencia.');
    }

    public function show(TrainingSession $training): Response
    {
        $training->load(['attendees' => fn ($query) => $query->with('department:id,name')->orderBy('full_name')]);

        return Inertia::render('Trainings/Show', [
            'session' => $training,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'sex_options' => Sex::options(),
        ]);
    }

    public function storeAttendee(Request $request, TrainingSession $training)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'sex' => ['nullable', Rule::in(Sex::values())],
            'position_title' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        $validated['sex'] = $validated['sex'] ?: null;

        $training->attendees()->create($validated);

        return redirect()->back()->with('message', 'Asistente agregado.');
    }

    public function destroyAttendee(TrainingSession $training, TrainingAttendee $attendee)
    {
        abort_unless($attendee->training_session_id === $training->id, 404);

        $attendee->delete();

        return redirect()->back()->with('message', 'Asistente eliminado.');
    }

    public function destroy(TrainingSession $training)
    {
        $training->delete();

        return redirect()
            ->route('trainings.index')
            ->with('message', 'Capacitación eliminada.');
    }
}
