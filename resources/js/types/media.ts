/** One file in the Files library, as the server presents it. */
export type MediaFile = {
    id: number;
    url: string;
    thumb_url: string | null;
    name: string;
    original_filename: string | null;
    is_image: boolean;
    format: string | null;
    bytes: number | null;
    width: number | null;
    height: number | null;
    alt: string | null;
    uploaded_by: string | null;
    created_at: string | null;
    can_edit: boolean;
};

export type MediaType = 'all' | 'images' | 'documents' | 'unused';

export type MediaPage = {
    data: MediaFile[];
    meta: { current_page: number; last_page: number; total: number };
};

export type MediaUsage = {
    articles: { title: string; edit_url: string | null }[];
    doc_pages: {
        id: number;
        title: string;
        product: string | null;
        edit_url: string | null;
    }[];
    avatars: number;
};
