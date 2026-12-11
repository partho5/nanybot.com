import { Head } from '@inertiajs/react';
import { MousePointerClick } from 'lucide-react';
import EmptyState from '@/components/admin/empty-state';
import PaginationNav from '@/components/admin/pagination-nav';
import TrackedLinkMaker from '@/components/admin/tracked-link-maker';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/admin/visitors';
import type { BreadcrumbItem } from '@/types';
import type { Paginated } from '@/types/article';

/** Keys the beacon and the server store in `visit_details`; every one may be missing. */
type VisitDetails = {
    path?: string | null;
    title?: string | null;
    referrer?: string | null;
    landing?: string | null;
    source?: string | null;
    medium?: string | null;
    campaign?: string | null;
    ip?: string | null;
    country?: string | null;
    user_agent?: string | null;
};

type VisitRow = {
    id: number;
    visited_at: string;
    visit_details: VisitDetails;
};

type Props = {
    visits: Paginated<VisitRow>;
};

type Day = { key: string; label: string; rows: VisitRow[] };

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Visitors', href: index() }];

const dayKey = new Intl.DateTimeFormat('en-CA'); // YYYY-MM-DD in the browser's time zone
const dayLabel = new Intl.DateTimeFormat(undefined, { dateStyle: 'full' });
const timeLabel = new Intl.DateTimeFormat(undefined, { timeStyle: 'medium' });

/** The list arrives newest first, so rows of one day are next to each other. */
function groupByDay(rows: VisitRow[]): Day[] {
    const days: Day[] = [];

    for (const row of rows) {
        const date = new Date(row.visited_at);
        const key = dayKey.format(date);
        const last = days[days.length - 1];

        if (last && last.key === key) {
            last.rows.push(row);
        } else {
            days.push({ key, label: dayLabel.format(date), rows: [row] });
        }
    }

    return days;
}

/** Values are shown exactly as stored; a missing value is a dash. */
function show(value: string | null | undefined): string {
    return value ? value : '—';
}

export default function Visitors({ visits }: Props) {
    const days = groupByDay(visits.data);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Visitors" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading
                    title="Visitors"
                    description="Every public page visit, newest first, with where the visitor came from. Sources are shown exactly as received."
                />

                <TrackedLinkMaker />

                {days.length === 0 ? (
                    <EmptyState
                        icon={MousePointerClick}
                        message="No visits recorded yet."
                    />
                ) : (
                    <div className="space-y-6" data-testid="visitors-list">
                        {days.map((day) => (
                            <section
                                key={day.key}
                                aria-labelledby={`day-${day.key}`}
                            >
                                <h2
                                    id={`day-${day.key}`}
                                    className="mb-2 flex items-baseline justify-between gap-4 text-sm font-semibold"
                                >
                                    <span>{day.label}</span>
                                    <span className="font-normal text-muted-foreground">
                                        {day.rows.length} visit
                                        {day.rows.length === 1 ? '' : 's'}
                                    </span>
                                </h2>
                                <ul className="divide-y rounded-xl border bg-card">
                                    {day.rows.map((row) => (
                                        <VisitItem key={row.id} row={row} />
                                    ))}
                                </ul>
                            </section>
                        ))}
                    </div>
                )}

                <PaginationNav page={visits} noun="visit" />

                <p className="text-xs text-muted-foreground">
                    IP geolocation by{' '}
                    <a
                        href="https://db-ip.com"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="underline underline-offset-2"
                    >
                        DB-IP
                    </a>
                </p>
            </div>
        </AppLayout>
    );
}

function VisitItem({ row }: { row: VisitRow }) {
    const d = row.visit_details;

    return (
        <li
            className="grid gap-x-4 gap-y-2 p-4 text-sm sm:grid-cols-2 lg:grid-cols-[6rem_1fr_1fr_1fr]"
            data-testid="visit-row"
        >
            <div className="font-mono text-xs text-muted-foreground">
                {timeLabel.format(new Date(row.visited_at))}
            </div>
            <div className="min-w-0">
                <p className="font-medium break-words">{show(d.source)}</p>
                <p className="text-xs break-words text-muted-foreground">
                    {show(d.medium)} / {show(d.campaign)}
                </p>
            </div>
            <div className="min-w-0">
                <p className="font-mono text-xs break-all">{show(d.path)}</p>
                <p className="text-xs break-all text-muted-foreground">
                    Landing: {show(d.landing)}
                </p>
            </div>
            <div className="min-w-0">
                <p className="break-words">
                    {show(d.country)}{' '}
                    <span className="font-mono text-xs text-muted-foreground">
                        {show(d.ip)}
                    </span>
                </p>
                <p className="text-xs break-all text-muted-foreground">
                    Referrer: {show(d.referrer)}
                </p>
            </div>
            <p className="text-xs break-words text-muted-foreground sm:col-span-2 lg:col-span-4 lg:col-start-2">
                {show(d.user_agent)}
            </p>
        </li>
    );
}
