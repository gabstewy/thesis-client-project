<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AssessmentItem;
use App\Models\AttendanceRecord;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\PeriodGrade;
use App\Models\Score;
use App\Models\StudentIntervention;
use App\Services\Audit\AuditLogQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** A teacher's own actions, plus any change to the records of their classes. */
class AuditLogController extends Controller
{
    public function __invoke(Request $request, AuditLogQuery $logs): Response
    {
        $userId = $request->user()->id;
        $offerings = ClassOffering::query()->where('teacher_id', $request->user()->teacher?->id ?? 0)->select('id');
        $periods = ClassPeriod::query()->whereIn('class_offering_id', $offerings)->select('id');
        $items = AssessmentItem::query()->whereIn('class_period_id', $periods)->select('id');
        $grades = PeriodGrade::query()->whereIn('class_period_id', $periods)->select('id');

        $records = [
            'ClassOffering' => $offerings,
            'ClassPeriod' => $periods,
            'AssessmentItem' => $items,
            'Score' => Score::query()->whereIn('assessment_item_id', $items)->select('id'),
            'PeriodGrade' => $grades,
            'StudentIntervention' => StudentIntervention::query()->whereIn('period_grade_id', $grades)->select('id'),
            'AttendanceRecord' => AttendanceRecord::query()->whereIn('class_offering_id', $offerings)->select('id'),
        ];

        return Inertia::render('teacher/audit-log', [
            'logs' => $logs->paginate([], function (Builder $query) use ($userId, $records) {
                $query->where('user_id', $userId);

                foreach ($records as $type => $ids) {
                    $query->orWhere(fn (Builder $query) => $query->where('auditable_type', $type)->whereIn('auditable_id', $ids));
                }
            }),
        ]);
    }
}
