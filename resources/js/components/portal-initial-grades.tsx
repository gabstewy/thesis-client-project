import type { PortalInitialGrade } from '@/types/portal';

export default function PortalInitialGrades({
    rows,
}: {
    rows: PortalInitialGrade[];
}) {
    if (rows.length === 0) return null;

    return (
        <section className="space-y-2">
            <h2 className="font-semibold">Initial grades (not final)</h2>
            <p className="text-sm text-muted-foreground">
                Based on the scores entered by the release date. The term grade
                can still change.
            </p>
            <div className="table-wrap">
                <table className="data-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Term</th>
                            <th>Initial grade</th>
                            <th>Status</th>
                            <th>Released</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => (
                            <tr key={row.id}>
                                <th>{row.subject}</th>
                                <td>{row.term}</td>
                                <td>
                                    {row.grade}
                                    {row.descriptor && (
                                        <span className="block text-xs text-muted-foreground">
                                            {row.descriptor}
                                        </span>
                                    )}
                                </td>
                                <td>{row.status_label ?? '—'}</td>
                                <td>{row.released_on}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}
