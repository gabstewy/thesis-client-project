import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PaginationLinks from '@/components/pagination-links';
import type { Paginated } from '@/types/pagination';

type Entry = {
    id: number;
    at: string | null;
    user: string;
    event: string;
    record: string;
    changes: string[];
};

export default function AuditLog({ logs }: { logs: Paginated<Entry> }) {
    return (
        <>
            <Head title="Audit log" />
            <div className="page">
                <Heading
                    title="Audit log"
                    description="Your actions and changes to your classes. Entries cannot be edited."
                />
                {logs.total === 0 ? (
                    <p className="empty-state">No entries to show.</p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>When</th>
                                        <th>Who</th>
                                        <th>Action</th>
                                        <th>Record</th>
                                        <th>Changes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {logs.data.map((log) => (
                                        <tr key={log.id}>
                                            <td className="whitespace-nowrap">
                                                {log.at
                                                    ? new Date(
                                                          log.at,
                                                      ).toLocaleString()
                                                    : '—'}
                                            </td>
                                            <td>{log.user}</td>
                                            <td>{log.event}</td>
                                            <td>{log.record}</td>
                                            <td>
                                                <ul>
                                                    {log.changes.map(
                                                        (change) => (
                                                            <li
                                                                key={change}
                                                                className="break-all"
                                                            >
                                                                {change}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <PaginationLinks paginated={logs} />
                    </>
                )}
            </div>
        </>
    );
}

AuditLog.layout = {
    breadcrumbs: [{ title: 'Audit Log', href: '/teacher/audit-log' }],
};
