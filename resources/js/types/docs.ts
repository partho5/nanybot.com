export type DocPageStatus = 'draft' | 'published';

/** One product as the Docs admin lists it. */
export type DocProductRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    intro: string | null;
    version: string | null;
    website_url: string | null;
    /** A SoftwareCategory value, e.g. "UtilitiesApplication". */
    application_category: string | null;
    operating_system: string | null;
    is_visible: boolean;
    position: number;
    /** Public docs home, only when the product is visible. */
    public_url: string | null;
};

/** One option of the product dialog's Software category select. */
export type SoftwareCategoryOption = {
    value: string;
    label: string;
};

/** A page inside a category on the Docs admin screen. */
export type DocPageRow = {
    id: number;
    title: string;
    slug: string;
    status: DocPageStatus;
    show_on_home: boolean;
    position: number;
    updated_at: string | null;
    /** Live URL, only when the page is published and its product is visible. */
    public_url: string | null;
    preview_url: string;
    edit_url: string;
};

export type DocCategoryRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    position: number;
    pages: DocPageRow[];
};

/** A saved page as the editor receives it. */
export type DocPageDetail = {
    id: number;
    title: string;
    slug: string;
    doc_product_id: number;
    doc_category_id: number;
    lead: string | null;
    meta_description: string | null;
    body: string;
    status: DocPageStatus;
    show_on_home: boolean;
    updated_at: string | null;
    public_url: string | null;
    preview_url: string;
    autosave_url: string;
};

/** Categories grouped by product, for the page form's category picker. */
export type DocCategoryOptionGroup = {
    product: { id: number; name: string };
    categories: { id: number; name: string }[];
};

/** Response of the autosave endpoints (create and update). */
export type DocAutosaveResponse = {
    id: number;
    slug: string;
    updated_at: string;
    edit_url: string;
    autosave_url: string;
    preview_url: string;
};
