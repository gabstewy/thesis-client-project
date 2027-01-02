<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradingPeriod;
use App\Models\InitialRelease;
use App\Models\InterventionType;
use App\Models\Semester;
use App\Services\Grading\InitialReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The school-wide initial grade dates, and (on its own page) the intervention steps. */
class ReleaseSettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/release-settings/index', [
            'releases' => InitialRelease::query()
                ->with(['semester.schoolYear', 'gradingPeriod'])
                ->withCount('grades')
                ->orderByDesc('release_on')
                ->get()
                ->map(fn (InitialRelease $release) => [
                    'id' => $release->id,
                    'semester' => $release->semester->schoolYear->name.' · '.$release->semester->name,
                    'term' => $release->gradingPeriod->name,
                    'release_on' => $release->release_on->toDateString(),
                    'released_at' => $release->released_at?->toDateString(),
                    'grades_count' => $release->grades_count,
                ]),
            'semesters' => Semester::query()->with('schoolYear')->orderByDesc('id')->get()
                ->map(fn (Semester $semester) => ['id' => $semester->id, 'label' => $semester->schoolYear->name.' · '.$semester->name]),
            'terms' => GradingPeriod::query()->whereNull('parent_id')->with('scheme')
                ->orderBy('grading_scheme_id')->orderBy('sequence')->get()
                ->map(fn (GradingPeriod $term) => ['id' => $term->id, 'label' => $term->name.' ('.$term->scheme->name.')']),
        ]);
    }

    public function steps(): Response
    {
        $types = InterventionType::query()->where('is_active', true)->orderBy('name')->get();

        return Inertia::render('admin/escalation-steps/index', [
            'types' => $types->map(fn (InterventionType $type) => ['id' => $type->id, 'name' => $type->name]),
            'steps' => collect([1, 2, 3])->map(fn (int $step) => $types->firstWhere('escalation_step', $step)?->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'grading_period_id' => ['required', 'integer', Rule::exists('grading_periods', 'id')->whereNull('parent_id')],
            'release_on' => ['required', 'date'],
        ]);

        $release = InitialRelease::query()->firstOrNew([
            'semester_id' => $data['semester_id'],
            'grading_period_id' => $data['grading_period_id'],
        ]);

        if ($release->released_at !== null) {
            throw ValidationException::withMessages(['release_on' => 'These initial grades were already released.']);
        }

        $release->release_on = $data['release_on'];
        $release->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Release date saved.']);

        return back();
    }

    public function release(InitialRelease $initialRelease, InitialReleaseService $service): RedirectResponse
    {
        $count = $service->release($initialRelease);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Released {$count} initial grades."]);

        return back();
    }

    public function updateSteps(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'steps' => ['required', 'array', 'size:3'],
            'steps.*' => ['required', 'integer', 'distinct', Rule::exists('intervention_types', 'id')->where('is_active', true)],
        ]);

        DB::transaction(function () use ($data) {
            // Saved one by one so each change is audited.
            InterventionType::query()->whereNotNull('escalation_step')->get()
                ->each(fn (InterventionType $type) => $type->update(['escalation_step' => null]));

            foreach (array_values($data['steps']) as $index => $id) {
                InterventionType::findOrFail($id)->update(['escalation_step' => $index + 1]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Intervention steps saved.']);

        return back();
    }
}
