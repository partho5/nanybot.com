import { router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import ExcerptSection from '@/components/article/excerpt-section';
import FeaturedImageSection from '@/components/article/featured-image-section';
import {
    openUnsavedPreview,
    parseTags,
    slugify,
    toLocalInput,
} from '@/components/article/form-utils';
import type { ArticleFormData } from '@/components/article/form-utils';
import OrganizeSection from '@/components/article/organize-section';
import PublishSection from '@/components/article/publish-section';
import SaveStatus from '@/components/article/save-status';
import type { AutosaveState } from '@/components/article/save-status';
import SeoSection from '@/components/article/seo-section';
import SlugField from '@/components/article/slug-field';
import TitleField from '@/components/article/title-field';
import InputError from '@/components/input-error';
import RichTextEditor from '@/components/rich-text-editor';
import { Button } from '@/components/ui/button';
import { errorMessage, sendJson } from '@/lib/http';
import { store, update } from '@/routes/admin/articles';
import {
    store as autosaveStore,
    update as autosaveUpdate,
} from '@/routes/admin/articles/autosave';
import { unsaved } from '@/routes/admin/articles/preview';
import type {
    ArticleDetail,
    ArticleStatus,
    AuthorOption,
    CategoryOption,
    StatusOption,
} from '@/types/article';

type Props = {
    article?: ArticleDetail;
    categories: CategoryOption[];
    authors: AuthorOption[];
    statuses: StatusOption[];
    isAdmin: boolean;
    defaultAuthorId: number;
    onCancel: () => void;
};

const LEAVE_MESSAGE = 'You have unsaved changes. Leave this page anyway?';

/** Quiet period after the last edit before a draft autosaves. */
const AUTOSAVE_DELAY_MS = 3000;

/** True when the editor holds no real content (empty doc is `<p></p>`). */
function isBlankBody(body: string): boolean {
    return (
        body.replace(/<[^>]*>/g, '').trim() === '' &&
        !/<(img|iframe)|data-type="youtube"/.test(body)
    );
}

/** Form state → request payload, shared by manual saves and autosave. */
function toPayload(data: ArticleFormData, isAdmin: boolean) {
    return {
        ...data,
        tags: parseTags(data.tags),
        slug: data.slug || null,
        category_id: data.category_id || null,
        author_id: isAdmin ? data.author_id : undefined,
        publish_at:
            data.status === 'scheduled' && data.publish_at
                ? new Date(data.publish_at).toISOString()
                : null,
    };
}

export default function ArticleForm({
    article,
    categories,
    authors,
    statuses,
    isAdmin,
    defaultAuthorId,
    onCancel,
}: Props) {
    const isEdit = Boolean(article);

    const form = useForm<ArticleFormData>({
        title: article?.title ?? '',
        slug: article?.slug ?? '',
        excerpt: article?.excerpt ?? '',
        meta_title: article?.meta_title ?? '',
        meta_description: article?.meta_description ?? '',
        body: article?.body ?? '',
        featured_image: article?.featured_image ?? '',
        featured_image_alt: article?.featured_image_alt ?? '',
        featured_image_caption: article?.featured_image_caption ?? '',
        tags: (article?.tags ?? []).join(', '),
        category_id: article?.category_id ? String(article.category_id) : '',
        author_id: String(article?.author_id ?? defaultAuthorId),
        status: (article?.status ?? 'draft') as ArticleStatus,
        publish_at: toLocalInput(article?.publish_at ?? null),
    });

    // On create the slug follows the title until the author edits it by hand.
    const [slugEdited, setSlugEdited] = useState(false);

    const isScheduled = form.data.status === 'scheduled';
    const isDraft = form.data.status === 'draft';

    // True while our own save request is in flight, so it never triggers the leave guard.
    const submittingRef = useRef(false);
    const dirtyRef = useRef(false);
    // Images uploaded in this session: any that did not make it into the saved article are deleted server-side.
    const uploadedRef = useRef<Set<string>>(new Set());

    useEffect(() => {
        dirtyRef.current = form.isDirty;
    }, [form.isDirty]);

    // ── Autosave (drafts only) ──────────────────────────────────────────
    // Where the draft lives on the server. A new article gets one on its first
    // autosave, and later saves (auto or manual) update that same draft.
    const targetRef = useRef<{ slug: string; autosaveUrl: string } | null>(
        null,
    );
    const [autosave, setAutosave] = useState<AutosaveState>({
        status: 'idle',
    });
    const [saved, setSaved] = useState<{
        updatedAt: string;
        previewUrl: string;
    } | null>(null);
    const autosaveChainRef = useRef<Promise<void> | null>(null);
    const latestRef = useRef({ form, isEdit, isAdmin });

    useEffect(() => {
        latestRef.current = { form, isEdit, isAdmin };
    });

    // A manual save re-renders with fresh props (the slug may have changed).
    useEffect(() => {
        if (article) {
            targetRef.current = {
                slug: article.slug,
                autosaveUrl: autosaveUpdate.url(article.slug),
            };
        }
    }, [article]);

    const canAutosave =
        form.data.status === 'draft' &&
        (!article || article.status === 'draft') &&
        form.data.title.trim() !== '' &&
        !isBlankBody(form.data.body);

    async function autosaveOnce(): Promise<void> {
        const { form: f, isEdit: editing, isAdmin: admin } = latestRef.current;

        if (submittingRef.current || !f.isDirty || f.data.status !== 'draft') {
            return;
        }

        const snapshot = f.data;
        const target = targetRef.current;
        const payload = toPayload(snapshot, admin);

        // On an existing article the slug is its URL key: renaming it stays a
        // manual save, so links on this page never point at a stale address.
        if (editing) {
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

            const json: {
                slug: string;
                updated_at: string;
                edit_url: string;
                autosave_url: string;
                preview_url: string;
            } = await res.json();

            targetRef.current = {
                slug: json.slug,
                autosaveUrl: json.autosave_url,
            };
            setSaved({
                updatedAt: json.updated_at,
                previewUrl: json.preview_url,
            });

            // What was sent is now the saved baseline; edits made meanwhile stay dirty.
            // On an existing article the slug was not sent, so a slug edit stays unsaved.
            latestRef.current.form.setDefaults(
                editing && target
                    ? { ...snapshot, slug: target.slug }
                    : snapshot,
            );

            // A new article now exists: point the address bar at it, so a
            // reload opens the draft instead of an empty form.
            if (!editing && window.location.href !== json.edit_url) {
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

        // Let a running autosave finish first, so a new article is never created twice.
        if (autosaveChainRef.current) {
            await autosaveChainRef.current;
        }

        form.transform((data) => ({
            ...toPayload(data, isAdmin),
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
            form.submit(update(target.slug), {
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
            // Hovering a sidebar link preloads its page; that is not leaving.
            if (event.detail.visit.prefetch) {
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

    const submitLabel = form.processing
        ? 'Saving…'
        : isDraft
          ? 'Save draft'
          : isScheduled
            ? 'Schedule'
            : isEdit && article?.is_published
              ? 'Update article'
              : 'Publish article';

    return (
        <form onSubmit={handleSubmit}>
            <div className="lg:flex lg:items-start lg:gap-8">
                <div className="min-w-0 flex-1 space-y-4 lg:max-w-[760px]">
                    <TitleField
                        value={form.data.title}
                        onChange={onTitleChange}
                        error={form.errors.title}
                        disabled={form.processing}
                    />

                    <SlugField
                        value={form.data.slug}
                        onChange={(slug) => {
                            setSlugEdited(true);
                            form.setData('slug', slug);
                        }}
                        isEdit={isEdit}
                        error={form.errors.slug}
                        disabled={form.processing}
                    />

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
                    aria-label="Article settings"
                    className="mt-8 space-y-4 lg:sticky lg:top-4 lg:-m-1 lg:mt-0 lg:max-h-[calc(100svh-2rem)] lg:w-80 lg:shrink-0 lg:overflow-y-auto lg:p-1"
                >
                    <PublishSection
                        form={form}
                        article={article}
                        statuses={statuses}
                        submitLabel={submitLabel}
                        status={
                            <SaveStatus
                                dirty={form.isDirty}
                                autosave={autosave}
                            />
                        }
                        savedAt={saved?.updatedAt ?? article?.updated_at}
                        previewUrl={saved?.previewUrl ?? article?.preview_url}
                        onCancel={onCancel}
                        onPreview={() =>
                            openUnsavedPreview(
                                unsaved.url(),
                                form.data,
                                article?.id,
                            )
                        }
                    />
                    <FeaturedImageSection
                        form={form}
                        onUploaded={(url) => uploadedRef.current.add(url)}
                    />
                    <OrganizeSection
                        form={form}
                        categories={categories}
                        authors={authors}
                        isAdmin={isAdmin}
                    />
                    <ExcerptSection form={form} />
                    <SeoSection form={form} />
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
