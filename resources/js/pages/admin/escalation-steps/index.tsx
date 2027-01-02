import { Head, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

type Props = {
    types: { id: number; name: string }[];
    steps: (number | null)[];
};

const stepHints = [
    'First time below 75',
    'Still below at the next check',
    'Still below after that',
];

export default function EscalationSteps({ types, steps }: Props) {
    const ladder = useForm({ steps: steps.map((id) => String(id ?? '')) });

    return (
        <>
            <Head title="Escalation steps" />
            <div className="page">
                <Heading
                    title="Escalation steps"
                    description="What to do when a student stays below 75. A check is each initial grade release and each term grade."
                />
                <form
                    className="panel space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        ladder.patch('/admin/release-settings/steps', {
                            preserveScroll: true,
                        });
                    }}
                >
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

EscalationSteps.layout = {
    breadcrumbs: [
        { title: 'Escalation steps', href: '/admin/escalation-steps' },
    ],
};
