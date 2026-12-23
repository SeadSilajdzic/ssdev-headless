export interface Reference {
    id: number;
    name: string;
}

export interface Paginated<T> {
    data: T[];
    meta: { current_page: number; last_page: number; from: number | null; to: number | null; total: number };
}

export interface RecordAbilities {
    edit: boolean;
    delete: boolean;
}
