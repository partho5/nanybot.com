import { Link, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import NativeSelect from '@/components/admin/native-select';
import Counter from '@/components/article/counter';
import {
    TEXTAREA,
    openUnsavedPreview,
    slugify,
    timeAgo,
} from '@/components/article/form-utils';
import SaveStatus from '@/components/article/save-status';
import type { AutosaveState } from '@/components/article/save-status';
import SidebarSection from '@/components/article/sidebar-section';
import { DocSlugField, DocTitleField } from '@/components/docs/doc-fields';
import InputError from '@/components/input-error';
import RichTextEditor from '@/components/rich-text-editor';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { errorMessage, sendJson } from '@/lib/http';
import { index } from '@/routes/admin/docs';
import { store, update } from '@/routes/admin/docs/pages';
import {
    store as autosaveStore,
    update as autosaveUpdate,
} from '@/routes/admin/docs/pages/autosave';
import { unsaved } from '@/routes/admin/docs/pages/preview';
import type {
    DocAutosaveResponse,
    DocCategoryOptionGroup,
    DocPageDetail,
    DocPageStatus,
} from '@/types/docs';

type Props = {
    /** The saved page being edited; omitted on create. */
    page?: DocPageDetail;
    categoryOptions: DocCategoryOptionGroup[];
    /** Category picked on create (from `?category=`), or the page's own category. */
    preselectCategoryId: number | null;
    /** Product the Cancel button returns to. */
    indexUrl: string;
};

export type DocPageFormData = {
    title: string;
    slug: string;
    doc_category_id: string;
    lead: string;
    meta_description: string;
    body: string;
    status: DocPageStatus;
    show_on_home: boolean;
};

const LEAVE_MESSAGE = 'You have unsaved changes. Leave this page anyway?';

/** Quiet period after the last edit before a draft autosaves (same as articles). */
const AUTOSAVE_DELAY_MS = 3000;

/**
 * The structure every new page opens with. It is part of the form's initial
 * state (see useForm below), so it is never an edit by itself.
 */
const PAGE_STARTER = [
    '<h2>Before you start</h2><p></p>',
    '<h2>Steps</h2><ol><li><p></p></li></ol>',
    '<h2>Result</h2><p></p>',
    '<h2>Troubleshooting</h2><p></p>',
    '<h2>Related pages</h2><p></p>',
].join('');

/** Visible text of an editor body, without markup. */
function bodyText(body: string): string {
    return body
        .replace(/<[^>]*>/g, '')
        .replace(/\s+/g, ' ')
        .trim();
}

/** True when the editor holds no real content (empty doc is `<p></p>`). */
function isBlankBody(body: string): boolean {
    return (
        bodyText(body) === '' && !/<(img|iframe)|data-type="youtube"/.test(body)
    );
}

/** True while the body is still only the starter headings: nothing the author wrote. */
function isStarterOnly(body: string): boolean {
    return (
        bodyText(body) === bodyText(PAGE_STARTER) &&
        !/<(img|iframe)|data-type="youtube"/.test(body)
    );
}

/** Form state → request payload, shared by manual saves and autosave. */
function toPayload(data: DocPageFormData) {
    return {
        ...data,
        slug: data.slug || null,
        lead: data.lead || null,
        meta_description: data.meta_description || null,
        doc_category_id: data.doc_category_id
            ? Number(data.doc_category_id)
            : null,
        // An untouched starter is not content: never store it as the page body.
        body: isStarterOnly(data.body) ? '' : data.body,
    };
}

export default function DocPageForm({
    page,
    categoryOptions,
    preselectCategoryId,
    indexUrl,
}: Props) {
    const isEdit = Boolean(page);

    const form = useForm<DocPageFormData>({
        title: page?.title ?? '',
        slug: page?.slug ?? '',
        doc_category_id: String(
            page?.doc_category_id ?? preselectCategoryId ?? '',
        ),
        lead: page?.lead ?? '',
        meta_description: page?.meta_description ?? '',
        // New pages open with the starter; it is part of the initial state, so it is not an edit.
        body: page ? page.body : PAGE_STARTER,
        status: page?.status ?? 'draft',
        show_on_home: page?.show_on_home ?? false,
    });

    // On create the slug follows the title until the author edits it by hand.
    const [slugEdited, setSlugEdited] = useState(false);

    const isDraft = form.data.status === 'draft';

    // True while our own save request is in flight, so it never triggers the leave guard.
    const submittingRef = useRef(false);
    const dirtyRef = useRef(false);
    // Images uploaded in this session: any that did not make it into the saved page are deleted server-side.
    const uploadedRef = useRef<Set<string>>(new Set());

    useEffect(() => {
        dirtyRef.current = form.isDirty;
    }, [form.isDirty]);

    // ── Autosave (drafts only) ──────────────────────────────────────────
    // Where the draft lives on the server. A new page gets one on its first
    // autosave; later saves (auto or manual) update that same page.
    const targetRef = useRef<{ id: number; autosaveUrl: string } | null>(
        page ? { id: page.id, autosaveUrl: autosaveUpdate.url(page.id) } : null,
    );
    const [autosave, setAutosave] = useState<AutosaveState>({
        status: 'idle',
    });
    const [saved, setSaved] = useState<{
        updatedAt: string;
        previewUrl: string;
    } | null>(null);
    const autosaveChainRef = useRef<Promise<void> | null>(null);
    const latestRef = useRef({ form });

    useEffect(() => {
        latestRef.current = { form };
    });

    const canAutosave =
        form.data.status === 'draft' &&
        (!page || page.status === 'draft') &&
        form.data.title.trim() !== '' &&
        form.data.doc_category_id !== '' &&
        !isBlankBody(form.data.body) &&
        !isStarterOnly(form.data.body);

    async function autosaveOnce(): Promise<void> {
        const { form: f } = latestRef.current;

        if (submittingRef.current || !f.isDirty || f.data.status !== 'draft') {
            return;
        }

        const snapshot = f.data;
        const target = targetRef.current;
        const payload = toPayload(snapshot);

        // On an existing page the slug is its URL key: renaming it stays a
        // manual save, so links on this page never point at a stale address.
        if (page) {
            delete (payload as Partial<typeof payload>).slug;
        }

        setAutosave({ status: 'saving' });

        try {
            const res = await sendJson(
                target ? target.autosaveUrl : autosaveStore.url(),
                target ? 'PUT' : 'POST',
                payload,
            );

            if (!res.ok) {
                setAutosave({
                    status: 'error',
                    message: await errorMessage(res),
                });

                return;
            }

            const json: DocAutosaveResponse = await res.json();

            targetRef.current = {
                id: json.id,
                autosaveUrl: json.autosave_url,
            };
            setSaved({
                updatedAt: json.updated_at,
                previewUrl: json.preview_url,
            });

            // What was sent is now the saved baseline; edits made meanwhile stay dirty.
            // On an existing page the slug was not sent, so a slug edit stays unsaved.
            latestRef.current.form.setDefaults(
                page ? { ...snapshot, slug: page.slug } : snapshot,
            );

            // A new page now exists: point the address bar at it, so a reload
            // opens the draft instead of an empty form.
            if (!page && window.location.href !== json.edit_url) {
                router.replace({
                    url: json.edit_url,
                    preserveState: true,
                    preserveScroll: true,
                });
            }

            setAutosave({ status: 'saved' });
        } catch {
            setAutosave({
                status: 'error',
                message: 'Network error',
            });
        }
    }

    // Autosaves run one after another, never in parallel.
    function queueAutosave(): Promise<void> {
        const next = (autosaveChainRef.current ?? Promise.resolve()).then(
            autosaveOnce,
        );
        autosaveChainRef.current = next;
        void next.finally(() => {
            if (autosaveChainRef.current === next) {
                autosaveChainRef.current = null;
            }
        });

        return next;
    }

    useEffect(() => {
        if (!form.isDirty || !canAutosave || form.processing) {
            return;
        }

        const timer = window.setTimeout(queueAutosave, AUTOSAVE_DELAY_MS);

        return () => window.clearTimeout(timer);
        // queueAutosave reads the latest state through refs.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data, form.isDirty, canAutosave, form.processing]);

    function onTitleChange(title: string) {
        form.setData((data) => ({
            ...data,
            title,
            slug: !isEdit && !slugEdited ? slugify(title) : data.slug,
        }));
    }

    async function handleSubmit(e?: FormEvent) {
        e?.preventDefault();

        if (form.processing || submittingRef.current) {
            return;
        }

        submittingRef.current = true;

        // Let a running autosave finish first, so a new page is never created twice.
        if (autosaveChainRef.current) {
            await autosaveChainRef.current;
        }

        form.transform((data) => ({
            ...toPayload(data),
            uploaded_images: [...uploadedRef.current],
        }));

        const options = {
            onSuccess: () => uploadedRef.current.clear(),
            onFinish: () => {
                submittingRef.current = false;
            },
        };

        const target = targetRef.current;

        if (target) {
            form.submit(update(target.id), {
                ...options,
                preserveScroll: true,
            });
        } else {
            form.submit(store(), options);
        }
    }

    // Ctrl/Cmd+S saves with the current status instead of the browser's "Save page".
    const submitRef = useRef(handleSubmit);

    useEffect(() => {
        submitRef.current = handleSubmit;
    });

    useEffect(() => {
        function onKeyDown(e: KeyboardEvent) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                submitRef.current();
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    // Unsaved-changes guards: in-app (Inertia) navigation and tab close / reload.
    useEffect(() => {
        const removeListener = router.on('before', (event) => {
            const { visit } = event.detail;

            // Hovering a sidebar link preloads its page, and our own autosave
            // replaces the address bar with the edit URL. Neither is leaving.
            if (visit.prefetch || visit.replace) {
                return;
            }

            if (!dirtyRef.current || submittingRef.current) {
                return;
            }

            return window.confirm(LEAVE_MESSAGE);
        });

        function onBeforeUnload(e: BeforeUnloadEvent) {
            if (dirtyRef.current && !submittingRef.current) {
                e.preventDefault();
            }
        }

        window.addEventListener('beforeunload', onBeforeUnload);

        return () => {
            removeListener();
            window.removeEventListener('beforeunload', onBeforeUnload);
        };
    }, []);

    function previewUnsaved() {
        openUnsavedPreview(
            unsaved.url(),
            {
                ...form.data,
                // Laravel's boolean rule rejects "true"/"false" in a form post.
                show_on_home: form.data.show_on_home ? '1' : '0',
            },
            targetRef.current?.id,
            'page_id',
        );
    }

    const savedAt = saved?.updatedAt ?? page?.updated_at ?? undefined;
    const previewUrl = saved?.previewUrl ?? page?.preview_url;

    const submitLabel = form.processing
        ? 'Saving…'
        : isDraft
          ? 'Save draft'
          : isEdit && page?.status === 'published'
            ? 'Update page'
            : 'Publish page';

    const hasCategories = categoryOptions.some(
        (group) => group.categories.length > 0,
    );

    return (
        <form onSubmit={handleSubmit}>
            <div className="lg:flex lg:items-start lg:gap-8">
                <div className="min-w-0 flex-1 space-y-4 lg:max-w-[760px]">
                    <DocTitleField
                        value={form.data.title}
                        onChange={onTitleChange}
                        error={form.errors.title}
                        disabled={form.processing}
                    />

                    <DocSlugField
                        value={form.data.slug}
                        onChange={(slug) => {
                            setSlugEdited(true);
                            form.setData('slug', slug);
                        }}
                        isEdit={isEdit}
                        error={form.errors.slug}
                        disabled={form.processing}
                    />

                    <div className="space-y-1.5">
                        <div className="flex items-baseline justify-between gap-2">
                            <Label htmlFor="lead">
                                Lead{' '}
                                <span className="font-normal text-muted-foreground">
                                    (optional)
                                </span>
                            </Label>
                            <Counter value={form.data.lead} max={300} />
                        </div>
                        <textarea
                            id="lead"
                            rows={2}
                            value={form.data.lead}
                            onChange={(e) =>
                                form.setData('lead', e.target.value)
                            }
                            placeholder="A sentence or two shown under the title"
                            aria-describedby="lead-help"
                            aria-invalid={form.errors.lead ? true : undefined}
                            disabled={form.processing}
                            className={TEXTAREA}
                        />
                        <p
                            id="lead-help"
                            className="text-xs text-muted-foreground"
                        >
                            One or two sentences: name the product and say what
                            this page helps the reader do.
                        </p>
                        <InputError message={form.errors.lead} />
                    </div>

                    <div className="space-y-1.5 pt-2">
                        <RichTextEditor
                            tall
                            value={form.data.body}
                            onChange={(v) => form.setData('body', v)}
                            onImageUploaded={(url) =>
                                uploadedRef.current.add(url)
                            }
                            placeholder="Start writing…"
                            disabled={form.processing}
                        />
                        <InputError message={form.errors.body} />
                    </div>
                </div>

                <aside
                    aria-label="Page settings"
                    className="mt-8 space-y-4 lg:sticky lg:top-4 lg:-m-1 lg:mt-0 lg:max-h-[calc(100svh-2rem)] lg:w-80 lg:shrink-0 lg:overflow-y-auto lg:p-1"
                >
                    <SidebarSection title="Publish">
                        <div className="space-y-1.5">
                            <Label htmlFor="status">Status</Label>
                            <NativeSelect
                                id="status"
                                value={form.data.status}
                                onChange={(e) =>
                                    form.setData(
                                        'status',
                                        e.target.value as DocPageStatus,
                                    )
                                }
                                disabled={form.processing}
                            >
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </NativeSelect>
                            <InputError message={form.errors.status} />
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <Button type="submit" disabled={form.processing}>
                                {submitLabel}
                            </Button>
                            <SaveStatus
                                dirty={form.isDirty}
                                autosave={autosave}
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                size="sm"
                                onClick={previewUnsaved}
                            >
                                Preview
                            </Button>
                            {previewUrl && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    asChild
                                >
                                    <a
                                        href={previewUrl}
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        Open saved preview
                                    </a>
                                </Button>
                            )}
                            {page?.public_url && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    asChild
                                >
                                    <a
                                        href={page.public_url}
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        View live
                                    </a>
                                </Button>
                            )}
                        </div>

                        <div className="flex items-center justify-between gap-3 border-t pt-3">
                            {savedAt ? (
                                <p
                                    className="text-xs text-muted-foreground"
                                    title={new Date(savedAt).toLocaleString()}
                                >
                                    Last saved {timeAgo(savedAt)}
                                </p>
                            ) : (
                                <p className="text-xs text-muted-foreground">
                                    Not saved yet
                                </p>
                            )}
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => router.visit(indexUrl)}
                                disabled={form.processing}
                            >
                                Cancel
                            </Button>
                        </div>
                    </SidebarSection>

                    <SidebarSection title="Organize">
                        <div className="space-y-1.5">
                            <Label htmlFor="doc_category_id">Category</Label>
                            <NativeSelect
                                id="doc_category_id"
                                value={form.data.doc_category_id}
                                onChange={(e) =>
                                    form.setData(
                                        'doc_category_id',
                                        e.target.value,
                                    )
                                }
                                aria-invalid={
                                    form.errors.doc_category_id
                                        ? true
                                        : undefined
                                }
                                disabled={form.processing || !hasCategories}
                            >
                                <option value="">Choose a category</option>
                                {categoryOptions.map(
                                    (group) =>
                                        group.categories.length > 0 && (
                                            <optgroup
                                                key={group.product.id}
                                                label={group.product.name}
                                            >
                                                {group.categories.map((c) => (
                                                    <option
                                                        key={c.id}
                                                        value={String(c.id)}
                                                    >
                                                        {c.name}
                                                    </option>
                                                ))}
                                            </optgroup>
                                        ),
                                )}
                            </NativeSelect>
                            {hasCategories ? (
                                <p className="text-xs text-muted-foreground">
                                    {isEdit
                                        ? 'Moving the page to another product changes its address.'
                                        : 'The page belongs to the product of its category.'}
                                </p>
                            ) : (
                                <p className="text-xs text-muted-foreground">
                                    There are no categories yet.{' '}
                                    <Link
                                        href={index()}
                                        className="underline underline-offset-4 hover:text-foreground"
                                    >
                                        Add one on the Docs screen
                                    </Link>{' '}
                                    first.
                                </p>
                            )}
                            <InputError message={form.errors.doc_category_id} />
                        </div>

                        <div className="flex items-start gap-3">
                            <Checkbox
                                id="show_on_home"
                                checked={form.data.show_on_home}
                                onCheckedChange={(checked) =>
                                    form.setData(
                                        'show_on_home',
                                        checked === true,
                                    )
                                }
                                disabled={form.processing}
                                className="mt-0.5"
                            />
                            <div className="space-y-0.5">
                                <Label htmlFor="show_on_home">
                                    Show on product docs home
                                </Label>
                                <p className="text-xs text-muted-foreground">
                                    Listed under &ldquo;Start here&rdquo;.
                                </p>
                            </div>
                        </div>
                        <InputError message={form.errors.show_on_home} />
                    </SidebarSection>

                    <SidebarSection title="Search">
                        <div className="space-y-1.5">
                            <div className="flex items-baseline justify-between gap-2">
                                <Label htmlFor="meta_description">
                                    Meta description
                                </Label>
                                <Counter
                                    value={form.data.meta_description}
                                    max={200}
                                />
                            </div>
                            <textarea
                                id="meta_description"
                                rows={3}
                                value={form.data.meta_description}
                                onChange={(e) =>
                                    form.setData(
                                        'meta_description',
                                        e.target.value,
                                    )
                                }
                                placeholder="Falls back to the lead, then the start of the text"
                                aria-invalid={
                                    form.errors.meta_description
                                        ? true
                                        : undefined
                                }
                                disabled={form.processing}
                                className={TEXTAREA}
                            />
                            <InputError
                                message={form.errors.meta_description}
                            />
                        </div>
                    </SidebarSection>
                </aside>
            </div>

            {/* Below lg the sidebar sits after the editor, so keep Save in reach. */}
            <div className="sticky bottom-0 z-20 -mx-4 mt-6 flex items-center justify-between gap-3 border-t bg-background/95 px-4 py-3 backdrop-blur md:-mx-6 md:px-6 lg:hidden">
                <div className="min-w-0">
                    <SaveStatus dirty={form.isDirty} autosave={autosave} />
                </div>
                <Button type="submit" disabled={form.processing}>
                    {submitLabel}
                </Button>
            </div>
        </form>
    );
}
