import { Head, router } from '@inertiajs/react';
import {
    Check,
    Copy,
    FileText,
    Loader2,
    Search,
    Trash2,
    Upload,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Heading from '@/components/heading';
import MediaGrid from '@/components/media/media-grid';
import { useLibraryUpload } from '@/components/media/use-library-upload';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import AppLayout from '@/layouts/app-layout';
import { formatBytes, LIBRARY_ACCEPT } from '@/lib/cloudinary';
import { errorMessage, sendJson } from '@/lib/http';
import { destroy, index, update, usage } from '@/routes/admin/files';
import type { BreadcrumbItem } from '@/types';
import type { MediaFile, MediaType, MediaUsage } from '@/types/media';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Files', href: index() }];

const TYPES: { value: MediaType; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'images', label: 'Images' },
    { value: 'documents', label: 'Documents' },
    { value: 'unused', label: 'Unused' },
];

type Props = {
    files: MediaFile[];
    pagination: { current_page: number; last_page: number; total: number };
    filters: { q: string; type: MediaType };
};

export default function Files({ files, pagination, filters }: Props) {
    const [q, setQ] = useState(filters.q ?? '');
    const [selected, setSelected] = useState<MediaFile | null>(null);
    const [dragging, setDragging] = useState(false);
    const fileRef = useRef<HTMLInputElement>(null);

    const { uploadFiles, busy, errors } = useLibraryUpload();

    function visit(
        params: Partial<{ q: string; type: MediaType; page: number }>,
    ) {
        const next = { q: filters.q, type: filters.type, page: 1, ...params };
        const query: Record<string, string | number> = {};

        if (next.q) {
            query.q = next.q;
        }

        if (next.type !== 'all') {
            query.type = next.type;
        }

        if (next.page > 1) {
            query.page = next.page;
        }

        router.get(index.url(), query, { preserveState: true, replace: true });
    }

    async function handleFiles(list: FileList | File[]) {
        const done = await uploadFiles(list);

        if (done.length) {
            // Newest first: show them on page one of "All".
            router.get(index.url(), {}, { preserveState: true, replace: true });
        }
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Files" />

            <div
                className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6"
                onDragOver={(e) => {
                    e.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={(e) => {
                    if (e.currentTarget === e.target) {
                        setDragging(false);
                    }
                }}
                onDrop={(e) => {
                    e.preventDefault();
                    setDragging(false);

                    if (e.dataTransfer.files.length) {
                        void handleFiles(e.dataTransfer.files);
                    }
                }}
            >
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Files"
                        description="Images and documents you can reuse in any article. Drop files anywhere on this page to upload."
                    />
                    <input
                        ref={fileRef}
                        type="file"
                        multiple
                        accept={LIBRARY_ACCEPT}
                        className="sr-only"
                        tabIndex={-1}
                        onChange={(e) => {
                            if (e.target.files?.length) {
                                void handleFiles(e.target.files);
                            }

                            e.target.value = '';
                        }}
                    />
                    <Button
                        type="button"
                        disabled={busy !== null}
                        onClick={() => fileRef.current?.click()}
                    >
                        {busy ? (
                            <>
                                <Loader2 className="animate-spin" /> {busy}
                            </>
                        ) : (
                            <>
                                <Upload /> Upload files
                            </>
                        )}
                    </Button>
                </div>

                {errors.length > 0 && (
                    <div className="space-y-1 rounded-md border border-destructive/40 p-3">
                        {errors.map((msg) => (
                            <p key={msg} className="text-sm text-destructive">
                                {msg}
                            </p>
                        ))}
                    </div>
                )}

                {dragging && (
                    <div className="rounded-md border-2 border-dashed border-primary p-6 text-center text-sm text-muted-foreground">
                        Drop to upload
                    </div>
                )}

                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <form
                        role="search"
                        className="relative flex-1"
                        onSubmit={(e) => {
                            e.preventDefault();
                            visit({ q: q.trim() });
                        }}
                    >
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Search by name or alt text…"
                            aria-label="Search files"
                            className="pl-8"
                        />
                    </form>
                    <div
                        role="tablist"
                        aria-label="File type"
                        className="flex gap-1 overflow-x-auto"
                    >
                        {TYPES.map((t) => (
                            <Button
                                key={t.value}
                                type="button"
                                role="tab"
                                aria-selected={filters.type === t.value}
                                size="sm"
                                variant={
                                    filters.type === t.value
                                        ? 'secondary'
                                        : 'ghost'
                                }
                                onClick={() => visit({ type: t.value })}
                            >
                                {t.label}
                            </Button>
                        ))}
                    </div>
                </div>

                {files.length > 0 ? (
                    <MediaGrid
                        files={files}
                        selectedId={selected?.id}
                        onSelect={setSelected}
                    />
                ) : (
                    <p className="py-16 text-center text-sm text-muted-foreground">
                        {filters.q || filters.type !== 'all'
                            ? 'No files match.'
                            : 'No files yet. Upload images or documents to reuse them in articles.'}
                    </p>
                )}

                {pagination.last_page > 1 && (
                    <nav
                        aria-label="Pages"
                        className="flex items-center justify-between gap-3 text-sm"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={pagination.current_page <= 1}
                            onClick={() =>
                                visit({ page: pagination.current_page - 1 })
                            }
                        >
                            Previous
                        </Button>
                        <span className="text-muted-foreground">
                            Page {pagination.current_page} of{' '}
                            {pagination.last_page} · {pagination.total} files
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={
                                pagination.current_page >= pagination.last_page
                            }
                            onClick={() =>
                                visit({ page: pagination.current_page + 1 })
                            }
                        >
                            Next
                        </Button>
                    </nav>
                )}
            </div>

            {selected && (
                <FileDetails
                    key={selected.id}
                    file={selected}
                    onClose={() => setSelected(null)}
                    onChanged={() =>
                        router.reload({ only: ['files', 'pagination'] })
                    }
                />
            )}
        </AppLayout>
    );
}

function FileDetails({
    file,
    onClose,
    onChanged,
}: {
    file: MediaFile;
    onClose: () => void;
    onChanged: () => void;
}) {
    const [name, setName] = useState(file.original_filename ?? '');
    const [alt, setAlt] = useState(file.alt ?? '');
    const [saving, setSaving] = useState(false);
    const [saved, setSaved] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [used, setUsed] = useState<MediaUsage | null>(null);
    const [copied, setCopied] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [deleting, setDeleting] = useState(false);

    useEffect(() => {
        let live = true;

        sendJson(usage.url(file.id), 'GET')
            .then((res) => (res.ok ? res.json() : null))
            .then((json) => live && setUsed(json))
            .catch(() => live && setUsed(null));

        return () => {
            live = false;
        };
    }, [file.id]);

    const inUse =
        used !== null &&
        (used.articles.length > 0 ||
            used.doc_pages.length > 0 ||
            used.avatars > 0);
    const changed =
        name !== (file.original_filename ?? '') || alt !== (file.alt ?? '');

    async function save() {
        setSaving(true);
        setError(null);

        const res = await sendJson(update.url(file.id), 'PATCH', {
            original_filename: name.trim() || null,
            alt: alt.trim() || null,
        });

        setSaving(false);

        if (!res.ok) {
            setError(await errorMessage(res));

            return;
        }

        setSaved(true);
        onChanged();
    }

    async function remove() {
        setDeleting(true);
        setError(null);

        const res = await sendJson(destroy.url(file.id), 'DELETE');

        setDeleting(false);

        if (!res.ok) {
            const json = await res
                .clone()
                .json()
                .catch(() => null);

            if (json?.articles) {
                setUsed({
                    articles: json.articles,
                    doc_pages: json.doc_pages ?? [],
                    avatars: json.avatars,
                });
            }

            setConfirming(false);
            setError(await errorMessage(res));

            return;
        }

        onClose();
        onChanged();
    }

    async function copy() {
        await navigator.clipboard.writeText(file.url);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1500);
    }

    return (
        <Sheet open onOpenChange={(open) => !open && onClose()}>
            <SheetContent
                className="w-full gap-0 overflow-y-auto sm:max-w-md"
                // Don't jump into (and select) the URL field on open.
                onOpenAutoFocus={(e) => e.preventDefault()}
            >
                <SheetHeader>
                    <SheetTitle className="truncate pr-6">
                        {file.name}
                    </SheetTitle>
                    <SheetDescription>
                        {[
                            file.format?.toUpperCase(),
                            formatBytes(file.bytes),
                            file.width && file.height
                                ? `${file.width}×${file.height}`
                                : null,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </SheetDescription>
                </SheetHeader>

                <div className="space-y-5 px-4 pb-6">
                    {file.is_image ? (
                        <img
                            src={file.url}
                            alt={file.alt ?? ''}
                            className="max-h-64 w-full rounded-md border bg-muted/30 object-contain"
                        />
                    ) : (
                        <a
                            href={file.url}
                            target="_blank"
                            rel="noopener"
                            className="flex h-32 flex-col items-center justify-center gap-1 rounded-md border bg-muted/30 text-muted-foreground hover:text-foreground"
                        >
                            <FileText className="size-10" />
                            <span className="text-xs">Open file</span>
                        </a>
                    )}

                    <div className="flex gap-2">
                        <Input
                            readOnly
                            value={file.url}
                            aria-label="File URL"
                            onFocus={(e) => e.currentTarget.select()}
                            className="text-xs"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            onClick={copy}
                            aria-label="Copy URL"
                            title="Copy URL"
                        >
                            {copied ? <Check /> : <Copy />}
                        </Button>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="file-name">Name</Label>
                        <Input
                            id="file-name"
                            value={name}
                            onChange={(e) => {
                                setName(e.target.value);
                                setSaved(false);
                            }}
                            disabled={!file.can_edit}
                        />
                    </div>

                    {file.is_image && (
                        <div className="space-y-1.5">
                            <Label htmlFor="file-alt">
                                Default alt text
                                <span className="ml-1 text-xs font-normal text-muted-foreground">
                                    (filled in when you use this image)
                                </span>
                            </Label>
                            <Input
                                id="file-alt"
                                value={alt}
                                onChange={(e) => {
                                    setAlt(e.target.value);
                                    setSaved(false);
                                }}
                                placeholder="Describe the image"
                                disabled={!file.can_edit}
                            />
                        </div>
                    )}

                    {file.can_edit && (
                        <div className="flex items-center gap-3">
                            <Button
                                type="button"
                                size="sm"
                                onClick={save}
                                disabled={!changed || saving}
                            >
                                {saving ? 'Saving…' : 'Save'}
                            </Button>
                            {saved && !changed && (
                                <span className="text-xs text-muted-foreground">
                                    Saved
                                </span>
                            )}
                        </div>
                    )}

                    <p className="text-xs text-muted-foreground">
                        Uploaded
                        {file.uploaded_by ? ` by ${file.uploaded_by}` : ''}
                        {file.created_at
                            ? ` on ${new Date(file.created_at).toLocaleDateString()}`
                            : ''}
                    </p>

                    <div className="space-y-2 border-t pt-4">
                        <h3 className="text-sm font-medium">Used in</h3>
                        {used === null ? (
                            <Loader2 className="size-4 animate-spin text-muted-foreground" />
                        ) : !inUse ? (
                            <p className="text-sm text-muted-foreground">
                                Not used anywhere.
                            </p>
                        ) : (
                            <ul className="space-y-1 text-sm">
                                {used.articles.map((a) => (
                                    <li key={a.title + a.edit_url}>
                                        {a.edit_url ? (
                                            <a
                                                href={a.edit_url}
                                                className="underline underline-offset-2"
                                            >
                                                {a.title}
                                            </a>
                                        ) : (
                                            a.title
                                        )}
                                    </li>
                                ))}
                                {used.avatars > 0 && (
                                    <li className="text-muted-foreground">
                                        {used.avatars === 1
                                            ? 'An author photo'
                                            : `${used.avatars} author photos`}
                                    </li>
                                )}
                            </ul>
                        )}
                        {used !== null && used.doc_pages.length > 0 && (
                            <div className="space-y-1 pt-2">
                                <h4 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                    Docs pages
                                </h4>
                                <ul className="space-y-1 text-sm">
                                    {used.doc_pages.map((p) => (
                                        <li key={p.id}>
                                            {p.edit_url ? (
                                                <a
                                                    href={p.edit_url}
                                                    className="underline underline-offset-2"
                                                >
                                                    {p.title}
                                                </a>
                                            ) : (
                                                p.title
                                            )}
                                            {p.product && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · {p.product}
                                                </span>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>

                    {error && (
                        <p className="text-sm text-destructive">{error}</p>
                    )}

                    {file.can_edit && (
                        <div className="border-t pt-4">
                            {!confirming ? (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive hover:text-destructive"
                                    disabled={used === null || inUse}
                                    title={
                                        inUse
                                            ? 'Remove it from the articles above first'
                                            : undefined
                                    }
                                    onClick={() => setConfirming(true)}
                                >
                                    <Trash2 /> Delete file
                                </Button>
                            ) : (
                                <div className="space-y-2">
                                    <p className="text-sm">
                                        Delete this file permanently? This
                                        cannot be undone.
                                    </p>
                                    <div className="flex gap-2">
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            size="sm"
                                            onClick={remove}
                                            disabled={deleting}
                                        >
                                            {deleting ? 'Deleting…' : 'Delete'}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => setConfirming(false)}
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </div>
                            )}
                            {inUse && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Files in use can't be deleted.
                                </p>
                            )}
                        </div>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    );
}
