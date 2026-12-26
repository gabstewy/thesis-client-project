import { Form, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ListSearchProps = {
    /** URL the search form submits to (the list page itself). */
    action: string;
    /** Current search term, kept in the input after navigation. */
    search?: string | null;
    placeholder?: string;
    /** Current active/inactive status filter, when this list supports it. */
    status?: string | null;
};

/**
 * GET search form for admin list pages. Submitting reloads the list with
 * `?search=...` (page 1), and the server keeps the term in pagination links.
 */
export default function ListSearch({
    action,
    search,
    placeholder,
    status,
}: ListSearchProps) {
    return (
        <Form
            method="get"
            action={action}
            options={{ preserveScroll: true, preserveState: true }}
            className="flex flex-wrap items-end gap-2"
        >
            {({ processing }) => (
                <>
                    <div className="grid min-w-64 flex-1 gap-2 sm:max-w-sm">
                        {placeholder !== undefined && (
                            <>
                                <Label
                                    htmlFor="list-search"
                                    className="sr-only"
                                >
                                    Search
                                </Label>
                                <Input
                                    // Remount when the term changes (e.g. after
                                    // clicking Clear) so defaultValue is honoured.
                                    key={search ?? ''}
                                    id="list-search"
                                    name="search"
                                    type="search"
                                    autoComplete="off"
                                    placeholder={placeholder}
                                    defaultValue={search ?? ''}
                                />
                            </>
                        )}
                    </div>
                    {status !== undefined && (
                        <div className="grid gap-2">
                            <Label htmlFor="list-status" className="sr-only">
                                Status
                            </Label>
                            <select
                                key={status ?? ''}
                                id="list-status"
                                name="status"
                                defaultValue={status ?? ''}
                                onChange={(event) =>
                                    event.currentTarget.form?.requestSubmit()
                                }
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="">All statuses</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    )}
                    {placeholder !== undefined && (
                        <Button
                            type="submit"
                            disabled={processing}
                            variant="outline"
                        >
                            Search
                        </Button>
                    )}
                    {(search || status) && (
                        <Button variant="ghost" asChild>
                            <Link href={action} preserveScroll>
                                Clear
                            </Link>
                        </Button>
                    )}
                </>
            )}
        </Form>
    );
}
