export interface CrmReference {
    id: number;
    name: string;
}

export interface CrmCompany extends CrmReference {
    website: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    city: string | null;
    country: string | null;
    owner: CrmReference | null;
    created_at: string | null;
}

export interface CrmContact extends CrmReference {
    email: string | null;
    phone: string | null;
    job_title: string | null;
    company: CrmReference | null;
    owner: CrmReference | null;
    created_at: string | null;
}

export type StageType = 'open' | 'won' | 'lost';

export interface CrmStage extends CrmReference {
    type: StageType;
    position: number;
}

export interface CrmDeal {
    id: number;
    title: string;
    amount: string;
    currency: string;
    stage: CrmStage;
    contact: CrmReference | null;
    company: CrmReference | null;
    owner: CrmReference | null;
    expected_close_on: string | null;
    closed_at: string | null;
    created_at: string | null;
}

export type ActivityType = 'note' | 'call' | 'meeting' | 'email' | 'task';

export type SubjectType = 'company' | 'contact' | 'deal';

export interface CrmActivity {
    id: number;
    type: ActivityType;
    body: string;
    subject: { type: SubjectType; id: number; name: string | null };
    author: CrmReference | null;
    assignee: CrmReference | null;
    due_on: string | null;
    overdue: boolean;
    completed_at: string | null;
    can_delete: boolean;
    created_at: string | null;
}

export interface Paginated<T> {
    data: T[];
    meta: { current_page: number; last_page: number; from: number | null; to: number | null; total: number };
}

export interface RecordAbilities {
    edit: boolean;
    delete: boolean;
}

export interface SuggestUrls {
    company: string;
    contact: string;
}

export interface RecordPreset {
    company: CrmReference | null;
    contact: CrmReference | null;
}
