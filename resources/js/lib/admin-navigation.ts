import { landing as gradeScaleLanding } from '@/actions/App/Http/Controllers/Admin/GradeScaleController';
import { current as gradingRulesLanding } from '@/actions/App/Http/Controllers/Admin/GradingSchemeController';
import { landing as interventionsLanding } from '@/actions/App/Http/Controllers/Admin/InterventionController';
import { landing as statusColorsLanding } from '@/actions/App/Http/Controllers/Admin/StatusRuleController';
import { index as classOfferingsIndex } from '@/routes/admin/class-offerings';
import { index as enrollmentsIndex } from '@/routes/admin/enrollments';
import { index as gradeComponentsIndex } from '@/routes/admin/grade-components';
import { index as gradingPeriodsIndex } from '@/routes/admin/grading-periods';
import { index as gradingSchemesIndex } from '@/routes/admin/grading-schemes';
import { index as guardiansIndex } from '@/routes/admin/guardians';
import { index as schoolYearsIndex } from '@/routes/admin/school-years';
import { index as sectionsIndex } from '@/routes/admin/sections';
import { index as semestersIndex } from '@/routes/admin/semesters';
import { index as studentsIndex } from '@/routes/admin/students';
import { index as subjectsIndex } from '@/routes/admin/subjects';
import { index as teachersIndex } from '@/routes/admin/teachers';
import { index as weightProfilesIndex } from '@/routes/admin/weight-profiles';

/**
 * The admin sidebar groups, their tabs, and the related pages inside a
 * tab. Every page keeps its own URL; the sidebar and TabLayout share this.
 */
export type AdminPage = {
    title: string;
    href: string;
    activeHrefs?: string[];
};

/** A tab may hold two closely related pages, shown as a second row. */
export type AdminTab = AdminPage & {
    pages?: AdminPage[];
};

export type AdminNavGroup = {
    title: string;
    href: string;
    tabs: AdminTab[];
};

export const adminNavGroups: AdminNavGroup[] = [
    {
        title: 'People',
        href: studentsIndex().url,
        tabs: [
            { title: 'Students', href: studentsIndex().url },
            { title: 'Teachers', href: teachersIndex().url },
            { title: 'Guardians', href: guardiansIndex().url },
        ],
    },
    {
        title: 'School Setup',
        href: schoolYearsIndex().url,
        tabs: [
            {
                title: 'Calendar',
                href: schoolYearsIndex().url,
                pages: [
                    { title: 'School Years', href: schoolYearsIndex().url },
                    { title: 'Semesters', href: semestersIndex().url },
                ],
            },
            {
                title: 'Subjects',
                href: subjectsIndex().url,
                pages: [
                    { title: 'All Subjects', href: subjectsIndex().url },
                    { title: 'Subject Sets', href: '/admin/subject-sets' },
                ],
            },
            { title: 'Sections', href: sectionsIndex().url },
        ],
    },
    {
        title: 'Classes',
        href: classOfferingsIndex().url,
        tabs: [
            { title: 'Class Offerings', href: classOfferingsIndex().url },
            { title: 'Enrollments', href: enrollmentsIndex().url },
            { title: 'Term Approvals', href: '/admin/class-periods' },
            { title: 'Initial Grades', href: '/admin/release-settings' },
        ],
    },
    {
        title: 'Grading Rules',
        href: gradingRulesLanding().url,
        tabs: [
            {
                title: 'Scheme',
                href: gradingRulesLanding().url,
                pages: [
                    {
                        title: 'Schemes',
                        href: gradingRulesLanding().url,
                        activeHrefs: [gradingSchemesIndex().url],
                    },
                    { title: 'Terms', href: gradingPeriodsIndex().url },
                ],
            },
            {
                title: 'Weights',
                href: weightProfilesIndex().url,
                pages: [
                    {
                        title: 'Weight Profiles',
                        href: weightProfilesIndex().url,
                    },
                    { title: 'Components', href: gradeComponentsIndex().url },
                ],
            },
            {
                title: 'Grade Scale',
                href: gradeScaleLanding().url,
                pages: [
                    { title: 'Scale', href: gradeScaleLanding().url },
                    { title: 'Status Colors', href: statusColorsLanding().url },
                ],
            },
            {
                title: 'Interventions',
                href: interventionsLanding().url,
                pages: [
                    { title: 'Actions', href: interventionsLanding().url },
                    {
                        title: 'Escalation Steps',
                        href: '/admin/escalation-steps',
                    },
                ],
            },
        ],
    },
    {
        title: 'System',
        href: '/admin/message-templates',
        tabs: [
            { title: 'Message Templates', href: '/admin/message-templates' },
            { title: 'Delivery Log', href: '/admin/notification-deliveries' },
            { title: 'Audit Log', href: '/admin/audit-log' },
        ],
    },
];

function pathMatches(path: string, href: string): boolean {
    return path === href || path.startsWith(`${href}/`);
}

/** Whether `path` belongs to a tab (its own URL or a declared alias). */
export function tabMatchesPath(tab: AdminTab, path: string): boolean {
    return [tab, ...(tab.pages ?? [])].some((page) =>
        [page.href, ...(page.activeHrefs ?? [])].some((href) =>
            pathMatches(path, href),
        ),
    );
}

/** The nav group a URL belongs to, or null outside the admin groups. */
export function adminGroupForPath(path: string): AdminNavGroup | null {
    for (const group of adminNavGroups) {
        if (group.tabs.some((tab) => tabMatchesPath(tab, path))) {
            return group;
        }
    }

    return null;
}

/** Whether any tab of the group matches `path` (sidebar highlighting). */
export function isPathInGroup(path: string, group: AdminNavGroup): boolean {
    return group.tabs.some((tab) => tabMatchesPath(tab, path));
}
