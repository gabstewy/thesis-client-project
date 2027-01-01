<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassOffering;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Admin only: the route group enforces the role. */
class SubjectSetController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/subject-sets/index', [
            'sets' => SubjectSet::with('subjects:id,code,title')->orderBy('name')->get()->map(fn (SubjectSet $set) => [
                'id' => $set->id,
                'name' => $set->name,
                'subject_ids' => $set->subjects->pluck('id'),
            ]),
            'subjects' => Subject::where('is_active', true)->orderBy('code')->get(['id', 'code', 'title']),
            'sections' => Section::orderBy('code')->get(['id', 'code']),
            'semesters' => Semester::with('schoolYear')->orderByDesc('is_current')->orderByDesc('id')->get()
                ->map(fn (Semester $semester) => ['id' => $semester->id, 'label' => $semester->schoolYear->name.' · '.$semester->name]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new SubjectSet);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject set created.')]);

        return back();
    }

    public function update(Request $request, SubjectSet $subjectSet): RedirectResponse
    {
        $this->save($request, $subjectSet);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject set updated.')]);

        return back();
    }

    /** Creates the missing classes. Existing ones are left alone. */
    public function apply(Request $request, SubjectSet $subjectSet): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ]);

        $created = DB::transaction(fn () => $subjectSet->subjects()->where('is_active', true)->get()
            ->map(fn (Subject $subject) => ClassOffering::firstOrCreate($data + ['subject_id' => $subject->id]))
            ->filter->wasRecentlyCreated
            ->count());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':count class(es) created. Assign teachers under Class Offerings.', ['count' => $created])]);

        return back();
    }

    private function save(Request $request, SubjectSet $set): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(SubjectSet::class, 'name')->ignore($set->id)],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['integer', 'distinct', 'exists:subjects,id'],
        ]);

        DB::transaction(function () use ($data, $set) {
            $set->fill(['name' => $data['name']])->save();
            $set->subjects()->sync($data['subject_ids']);
        });
    }
}
