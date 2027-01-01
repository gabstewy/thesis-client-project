import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Subject = { id: number; code: string; title: string };
type SubjectSet = { id: number; name: string; subject_ids: number[] };
type Props = {
    sets: SubjectSet[];
    subjects: Subject[];
    sections: { id: number; code: string }[];
    semesters: { id: number; label: string }[];
};

function SetForm({ set, subjects }: { set?: SubjectSet; subjects: Subject[] }) {
    const form = useForm({
        name: set?.name ?? '',
        subject_ids: set?.subject_ids ?? ([] as number[]),
    });
    const key = set?.id ?? 'new';

    return (
        <form
            className="space-y-4"
            onSubmit={(event) => {
                event.preventDefault();

                if (set) {
                    form.patch(`/admin/subject-sets/${set.id}`, {
                        preserveScroll: true,
                    });
                } else {
                    form.post('/admin/subject-sets', {
                        preserveScroll: true,
                        onSuccess: () => form.reset(),
                    });
                }
            }}
        >
            <div className="grid gap-2">
                <Label htmlFor={`name-${key}`}>Set name</Label>
                <Input
                    id={`name-${key}`}
                    value={form.data.name}
                    placeholder="e.g. STEM Grade 11"
                    required
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                />
                <InputError message={form.errors.name} />
            </div>
            <fieldset className="grid gap-2 sm:grid-cols-2">
                <legend className="mb-2 text-sm font-medium">Subjects</legend>
                {subjects.map((subject) => (
                    <label
                        key={subject.id}
                        className="flex items-center gap-2 text-sm"
                    >
                        <input
                            type="checkbox"
                            checked={form.data.subject_ids.includes(subject.id)}
                            onChange={(event) =>
                                form.setData(
                                    'subject_ids',
                                    event.target.checked
                                        ? [...form.data.subject_ids, subject.id]
                                        : form.data.subject_ids.filter(
                                              (id) => id !== subject.id,
                                          ),
                                )
                            }
                        />
                        {subject.code} · {subject.title}
                    </label>
                ))}
            </fieldset>
            <InputError message={form.errors.subject_ids} />
            <Button disabled={form.processing}>
                {set ? 'Save set' : 'Create set'}
            </Button>
        </form>
    );
}

function ApplyForm({
    set,
    sections,
    semesters,
}: {
    set: SubjectSet;
    sections: Props['sections'];
    semesters: Props['semesters'];
}) {
    const [section, setSection] = useState('');
    const [semester, setSemester] = useState(String(semesters[0]?.id ?? ''));

    return (
        <div className="flex flex-wrap items-end gap-3 border-t pt-4">
            <label className="grid gap-1 text-sm font-medium">
                Section
                <select
                    className="form-select"
                    value={section}
                    onChange={(event) => setSection(event.target.value)}
                >
                    <option value="">Select…</option>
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
                    value={semester}
                    onChange={(event) => setSemester(event.target.value)}
                >
                    {semesters.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.label}
                        </option>
                    ))}
                </select>
            </label>
            <Button
                type="button"
                variant="outline"
                disabled={!section || !semester}
                onClick={() =>
                    router.post(
                        `/admin/subject-sets/${set.id}/apply`,
                        { section_id: section, semester_id: semester },
                        { preserveScroll: true },
                    )
                }
            >
                Apply to section
            </Button>
        </div>
    );
}

export default function Index({ sets, subjects, sections, semesters }: Props) {
    return (
        <>
            <Head title="Subject sets" />
            <div className="page page-sections">
                <Heading
                    title="Subject sets"
                    description="List the subjects once, then apply the set to a section to create its classes."
                />
                {sets.map((set) => (
                    <section key={set.id} className="panel space-y-4">
                        <SetForm set={set} subjects={subjects} />
                        <ApplyForm
                            set={set}
                            sections={sections}
                            semesters={semesters}
                        />
                    </section>
                ))}
                <section className="panel space-y-4">
                    <Heading variant="small" title="New set" />
                    <SetForm subjects={subjects} />
                </section>
            </div>
        </>
    );
}
