import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';

type Props = {
    student: { name: string; student_no: string; contact_no: string | null };
    guardians: {
        id: number;
        name: string;
        relationship: string | null;
        contact_no: string | null;
    }[];
    section: string;
    subjects: {
        id: number;
        subject: string;
        teacher: string | null;
        attendance: Record<'present' | 'absent' | 'late' | 'excused', number>;
        terms: {
            term: string;
            initial: string | null;
            grade: string | null;
            status: string | null;
            state: string;
            interventions: string[];
        }[];
    }[];
    backUrl: string;
};

export default function AdvisoryStudent({
    student,
    guardians,
    section,
    subjects,
    backUrl,
}: Props) {
    return (
        <>
            <Head title={student.name} />
            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={student.name}
                        description={`${student.student_no} · ${section} · ${student.contact_no ?? 'No mobile number'}`}
                    />
                    <Button asChild variant="outline">
                        <Link href={backUrl}>Back to advisory</Link>
                    </Button>
                </div>
                <p className="text-sm text-muted-foreground">
                    Parents:{' '}
                    {guardians.length === 0
                        ? 'none linked'
                        : guardians
                              .map(
                                  (guardian) =>
                                      `${guardian.name} (${guardian.relationship ?? 'guardian'}, ${guardian.contact_no ?? 'no number'})`,
                              )
                              .join('; ')}
                </p>
                {subjects.length === 0 && (
                    <p className="empty-state">No classes this semester.</p>
                )}
                {subjects.map((item) => (
                    <section
                        key={item.id}
                        className="panel max-w-none space-y-3"
                    >
                        <div>
                            <h2 className="font-semibold">{item.subject}</h2>
                            <p className="text-sm text-muted-foreground">
                                {item.teacher ?? 'No teacher yet'} · Present{' '}
                                {item.attendance.present}, Late{' '}
                                {item.attendance.late}, Absent{' '}
                                {item.attendance.absent}, Excused{' '}
                                {item.attendance.excused}
                            </p>
                        </div>
                        {item.terms.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No grades yet.
                            </p>
                        ) : (
                            <div className="table-wrap">
                                <table className="data-table">
                                    <thead>
                                        <tr>
                                            <th>Term</th>
                                            <th>Initial</th>
                                            <th>Grade</th>
                                            <th>Status</th>
                                            <th>State</th>
                                            <th>Interventions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {item.terms.map((term) => (
                                            <tr key={term.term}>
                                                <th>{term.term}</th>
                                                <td>{term.initial ?? '—'}</td>
                                                <td>{term.grade ?? '—'}</td>
                                                <td>{term.status ?? '—'}</td>
                                                <td className="capitalize">
                                                    {term.state.replace(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </td>
                                                <td>
                                                    {term.interventions.join(
                                                        ', ',
                                                    ) || '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                ))}
            </div>
        </>
    );
}

AdvisoryStudent.layout = {
    breadcrumbs: [{ title: 'My Advisory', href: '/teacher/advisory' }],
};
