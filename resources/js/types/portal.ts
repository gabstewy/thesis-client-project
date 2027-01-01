import type { AttendanceSummary } from '@/types/attendance';

export type PortalTermGrade = {
    term: string;
    grade: string;
    status_label: string | null;
    status_color: string | null;
    descriptor: string | null;
    approved_at: string | null;
};

export type PortalClass = {
    id: number;
    subject: string;
    section: string;
    semester: string;
    school_year: string;
    terms: PortalTermGrade[];
};

export type PortalInitialGrade = {
    id: number;
    subject: string;
    term: string;
    grade: string;
    descriptor: string | null;
    status_label: string | null;
    released_on: string | null;
};

export type PortalStudent = {
    id: number;
    student_no: string;
    name: string;
    classes: PortalClass[];
    initialGrades: PortalInitialGrade[];
    attendance?: AttendanceSummary[];
};
