import type { Reference } from '@headless/types/records';

export type EntryStatus = 'draft' | 'scheduled' | 'published';

export type CmsSection = 'pages' | 'posts';

export interface CmsMedia {
    id: number;
    name: string;
    alt: string | null;
    url: string;
}

export interface EntrySummary {
    id: number;
    title: string;
    slug: string;
    status: EntryStatus;
    published_at: string | null;
    menu_position: number | null;
    author: Reference | null;
    updated_at: string | null;
}

export interface CmsEntry extends EntrySummary {
    excerpt: string | null;
    body: string | null;
    cover: CmsMedia | null;
}

export interface CmsRevision {
    id: number;
    title: string;
    replaced_by: Reference | null;
    replaced_at: string | null;
}

export interface CmsAbilities {
    edit: boolean;
    publish: boolean;
    delete: boolean;
}

export interface UploadLimits {
    accept: string[];
    maxKilobytes: number;
}

export interface MenuLink {
    title: string;
    url: string;
}

export interface PublicEntrySummary {
    title: string;
    slug: string;
    excerpt: string | null;
    cover: { url: string; alt: string | null } | null;
    published_at: string | null;
}

export interface PublicEntry extends PublicEntrySummary {
    html: string;
}
