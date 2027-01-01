import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PortalInitialGrades from '@/components/portal-initial-grades';
import PortalSmsLink from '@/components/portal-sms-link';
import PortalTermGrades from '@/components/portal-term-grades';
import type { PortalClass, PortalInitialGrade } from '@/types/portal';
import {
    AttendanceMonthSelector,
    AttendanceSummaryTable,
} from '@/components/attendance-summary';
import type { AttendanceSummary } from '@/types/attendance';

type StudentHomeProps = {
    student: {
        student_no: string;
        name: string;
    };
    classes: PortalClass[];
    initialGrades: PortalInitialGrade[];
    month: string;
    attendance: AttendanceSummary[];
};

export default function StudentHome({
    student,
    classes,
    initialGrades,
    month,
    attendance,
}: StudentHomeProps) {
    return (
        <>
            <Head title="My grades" />
            <div className="space-y-6 p-4">
                <Heading
                    title="My grades"
                    description={`${student.name} · ${student.student_no}`}
                />
                <p className="text-sm text-muted-foreground">
                    This demo shows term grades after admin approval.
                </p>
                <PortalSmsLink />
                <PortalInitialGrades rows={initialGrades} />
                <PortalTermGrades classes={classes} />
                <section className="space-y-3">
                    <Heading
                        title="Attendance"
                        description="Your monthly attendance by subject."
                    />
                    <AttendanceMonthSelector month={month} action="/student" />
                    <AttendanceSummaryTable rows={attendance} />
                </section>
            </div>
        </>
    );
}
