<?php

namespace App\Services\Attendance;

use App\Models\AttendanceRecord;
use Illuminate\Support\Collection;

/** Warnings for one student in one class. */
class AttendanceAlerts
{
    /** The 20% rule is only judged once this many days are recorded. */
    private const MINIMUM_DAYS = 10;

    /**
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array<int, string>
     */
    public function messages(Collection $records): array
    {
        $absent = 0;
        $streak = 0;
        $longest = 0;

        foreach ($records->sortBy(fn (AttendanceRecord $record) => $record->attended_on) as $record) {
            $status = $record->status->value;

            if ($status === 'absent') {
                $absent++;
                $longest = max($longest, ++$streak);
            } elseif ($status !== 'excused') {
                // An excused day neither adds to a run nor ends it.
                $streak = 0;
            }
        }

        $days = $records->count();
        $messages = [];

        if ($longest >= 5) {
            $messages[] = "{$longest} absences in a row: adviser should follow up";
        }

        if ($absent >= 12) {
            $messages[] = "{$absent} absences: meet the parents";
        }

        if ($days >= self::MINIMUM_DAYS && $absent * 5 > $days) {
            $messages[] = "Absent {$absent} of {$days} recorded days (over 20%)";
        }

        return $messages;
    }
}
