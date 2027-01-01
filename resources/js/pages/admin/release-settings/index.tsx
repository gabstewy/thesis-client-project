import { Head, router, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Option = { id: number; label: string };
type Props = {
    releases: {
        id: number;
        semester: string;
        term: string;
        release_on: string;
        released_at: string | null;
        grades_count: number;
    }[];
    semesters: Option[];
    terms: Option[];
    types: { id: number; name: string }[];
    steps: (number | null)[];
};

const stepHints = [
    'First time below 75',
    'Still below at the next check',
    'Still below after that',
];

export default function ReleaseSettings({
    releases,
    semesters,
    terms,
    types,
    steps,
}: Props) {
    const schedule = useForm({
        semester_id: String(semesters[0]?.id ?? ''),
        grading_period_id: String(terms[0]?.id ?? ''),
        release_on: '',
    });
    const ladder = useForm({ steps: steps.map((id) => String(id ?? '')) });

    return (
        <>
            <Head title="Release and escalation" />
            <div className="page page-sections">
                <Heading
                    title="Release and escalation"
                    description="Set one date for the whole school to show initial grades, and the steps taken when a student stays below 75."
                />

                <section className="panel max-w-none space-y-4">
                    <Heading variant="small" title="Initial grade dates" />
                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            schedule.post('/admin/release-settings', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <label className="grid gap-1 text-sm font-medium">
                            Semester
                            <select
                                className="form-select"
                                value={schedule.data.semester_id}
                                onChange={(event) =>
                                    schedule.setData(
                                        'semester_id',
                                        event.target.value,
                                    )
                                }
                            >
                                {semesters.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Term
                            <select
                                className="form-select"
                                value={schedule.data.grading_period_id}
                                onChange={(event) =>
                                    schedule.setData(
                                        'grading_period_id',
                                        event.target.value,
                                    )
                                }
                            >
                                {terms.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Release date
                            <Input
                                type="date"
                                required
                                value={schedule.data.release_on}
                                onChange={(event) =>
                                    schedule.setData(
                                        'release_on',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                        <Button disabled={schedule.processing}>
                            Save date
                        </Button>
                    </form>
                    <InputError message={schedule.errors.release_on} />
                    <InputError message={schedule.errors.semester_id} />
                    <InputError message={schedule.errors.grading_period_id} />

                    {releases.length === 0 ? (
                        <p className="empty-state">No dates set yet.</p>
                    ) : (
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Semester</th>
                                        <th>Term</th>
                                        <th>Date</th>
                                        <th>State</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {releases.map((release) => (
                                        <tr key={release.id}>
                                            <td>{release.semester}</td>
                                            <td>{release.term}</td>
                                            <td>{release.release_on}</td>
                                            <td>
                                                {release.released_at ? (
                                                    `Released ${release.released_at} (${release.grades_count} grades)`
                                                ) : (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            if (
                                                                window.confirm(
                                                                    'Release these initial grades to students and parents now? This cannot be undone.',
                                                                )
                                                            )
                                                                router.post(
                                                                    `/admin/release-settings/${release.id}/release`,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                        }}
                                                    >
                                                        Release now
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <form
                    className="panel space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        ladder.patch('/admin/release-settings/steps', {
                            preserveScroll: true,
                        });
                    }}
                >
                    <Heading variant="small" title="Intervention steps" />
                    <p className="text-sm text-muted-foreground">
                        A check is each initial grade release and each term
                        grade. Steps keep counting within a school year.
                    </p>
                    {ladder.data.steps.map((value, index) => (
                        <label
                            key={index}
                            className="grid gap-1 text-sm font-medium"
                        >
                            Step {index + 1}: {stepHints[index]}
                            <select
                                className="form-select"
                                required
                                value={value}
                                onChange={(event) =>
                                    ladder.setData(
                                        'steps',
                                        ladder.data.steps.map((old, i) =>
                                            i === index
                                                ? event.target.value
                                                : old,
                                        ),
                                    )
                                }
                            >
                                <option value="">Select…</option>
                                {types.map((type) => (
                                    <option key={type.id} value={type.id}>
                                        {type.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    ))}
                    <InputError message={Object.values(ladder.errors)[0]} />
                    <Button disabled={ladder.processing}>Save steps</Button>
                </form>
            </div>
        </>
    );
}

ReleaseSettings.layout = {
    breadcrumbs: [
        { title: 'Release and escalation', href: '/admin/release-settings' },
    ],
};
