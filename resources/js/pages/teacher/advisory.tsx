import { Head, Link, router } from '@inertiajs/react';
import Heading from '@/components/heading';

type Props = {
    sections: { id: number; code: string }[];
    semesters: { id: number; label: string }[];
    sectionId: number | null;
    semesterId: number | null;
    students: {
        id: number;
        student_no: string;
        name: string;
        subjects: number;
        at_risk: number;
        watch: number;
        absences: number;
        alerts: string[];
        url: string;
    }[];
};

export default function Advisory({
    sections,
    semesters,
    sectionId,
    semesterId,
    students,
}: Props) {
    return (
        <>
            <Head title="My advisory" />
            <div className="page">
                <Heading
                    title="My advisory"
                    description="Your advisory students across all their subjects. View only."
                />
                {sections.length === 0 ? (
                    <p className="empty-state">
                        You are not the adviser of any section.
                    </p>
                ) : (
                    <>
                        <div className="flex flex-wrap gap-3">
                            <label className="grid gap-1 text-sm font-medium">
                                Section
                                <select
                                    className="form-select"
                                    value={sectionId ?? ''}
                                    onChange={(event) =>
                                        router.get('/teacher/advisory', {
                                            section: event.target.value,
                                        })
                                    }
                                >
                                    {sections.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.code}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="grid gap-1 text-sm font-medium">
                                Semester
                                <select
                                    className="form-select"
                                    value={semesterId ?? ''}
                                    onChange={(event) =>
                                        router.get('/teacher/advisory', {
                                            section: String(sectionId),
                                            semester: event.target.value,
                                        })
                                    }
                                >
                                    {semesters.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        </div>
                        {students.length === 0 ? (
                            <p className="empty-state">
                                No enrolled students yet.
                            </p>
                        ) : (
                            <div className="table-wrap">
                                <table className="data-table">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Subjects graded</th>
                                            <th>At risk (Red)</th>
                                            <th>Watch (Yellow)</th>
                                            <th>Absences</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {students.map((student) => (
                                            <tr key={student.id}>
                                                <th>
                                                    <Link
                                                        href={student.url}
                                                        className="underline underline-offset-4"
                                                    >
                                                        {student.name}
                                                    </Link>
                                                    <span className="block text-xs font-normal text-muted-foreground">
                                                        {student.student_no}
                                                    </span>
                                                </th>
                                                <td>{student.subjects}</td>
                                                <td>{student.at_risk}</td>
                                                <td>{student.watch}</td>
                                                <td>
                                                    {student.absences}
                                                    {student.alerts.map(
                                                        (alert) => (
                                                            <span
                                                                key={alert}
                                                                className="block text-xs font-medium text-destructive"
                                                            >
                                                                {alert}
                                                            </span>
                                                        ),
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

Advisory.layout = {
    breadcrumbs: [{ title: 'My Advisory', href: '/teacher/advisory' }],
};
