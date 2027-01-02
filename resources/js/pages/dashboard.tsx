import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { adminNavGroups } from '@/lib/admin-navigation';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

const groupHelp: Record<string, string> = {
    People: 'Students, teachers and guardians, and their accounts.',
    'School Setup':
        'School years, semesters, subjects, sections and subject sets.',
    Classes: 'Class offerings, enrollments, approvals and initial grades.',
    'Grading Rules': 'Schemes, weights, grade scale and interventions.',
    System: 'Message wording, the delivery log and the audit log.',
};

type Task = { count: number; label: string; href: string };

const shortcuts = [
    { label: 'Add student', href: '/admin/students/create' },
    { label: 'Add teacher', href: '/admin/teachers/create' },
    { label: 'Add class', href: '/admin/class-offerings/create' },
    { label: 'Enroll student', href: '/admin/enrollments/create' },
];

export default function Dashboard({ tasks = [] }: { tasks?: Task[] }) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isAdmin = auth.user.role === 'admin';

    return (
        <>
            <Head title="Dashboard" />

            <div className="page">
                <Heading
                    title={`Welcome, ${auth.user.name}`}
                    description={
                        isAdmin
                            ? 'Choose what you want to manage.'
                            : 'Use the menu to get started.'
                    }
                />

                {isAdmin && (
                    <>
                        <section className="max-w-3xl space-y-2">
                            <h2 className="font-semibold">Needs attention</h2>
                            {tasks.length === 0 ? (
                                <p className="empty-state">
                                    Nothing is waiting for you.
                                </p>
                            ) : (
                                <ul className="divide-y overflow-hidden rounded-xl border bg-card">
                                    {tasks.map((task) => (
                                        <li key={task.label}>
                                            <Link
                                                href={task.href}
                                                className="flex items-center gap-3 px-5 py-3 outline-none hover:bg-accent focus-visible:bg-accent"
                                            >
                                                <span className="min-w-8 text-lg font-semibold">
                                                    {task.count}
                                                </span>
                                                <span>{task.label}</span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                        <div className="flex max-w-3xl flex-wrap gap-2">
                            {shortcuts.map((shortcut) => (
                                <Button
                                    key={shortcut.href}
                                    asChild
                                    variant="outline"
                                >
                                    <Link href={shortcut.href}>
                                        {shortcut.label}
                                    </Link>
                                </Button>
                            ))}
                        </div>
                        <ul className="max-w-3xl divide-y overflow-hidden rounded-xl border bg-card">
                            {adminNavGroups.map((group) => (
                                <li key={group.title}>
                                    <Link
                                        href={group.href}
                                        className="flex items-center justify-between gap-4 px-5 py-4 transition-colors outline-none hover:bg-accent focus-visible:bg-accent"
                                    >
                                        <span>
                                            <span className="block font-medium">
                                                {group.title}
                                            </span>
                                            <span className="block text-sm text-muted-foreground">
                                                {groupHelp[group.title]}
                                            </span>
                                        </span>
                                        <ChevronRight
                                            aria-hidden="true"
                                            className="size-4 shrink-0 text-muted-foreground"
                                        />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
