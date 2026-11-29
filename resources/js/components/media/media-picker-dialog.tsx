import { Loader2, Search, Upload } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import MediaGrid from '@/components/media/media-grid';
import { useLibraryUpload } from '@/components/media/use-library-upload';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { LIBRARY_ACCEPT } from '@/lib/cloudinary';
import { sendJson } from '@/lib/http';
import { browse } from '@/routes/admin/files';
import type { MediaFile, MediaPage } from '@/types/media';

/**
 * Pick a file from the Files library, or upload a new one into it.
 * `imagesOnly` hides documents (featured image, article images).
 */
export default function MediaPickerDialog({
    imagesOnly = false,
    title = 'Choose from Files',
    onSelect,
    onClose,
}: {
    imagesOnly?: boolean;
    title?: string;
    onSelect: (file: MediaFile) => void;
    onClose: () => void;
}) {
    const [q, setQ] = useState('');
    const [files, setFiles] = useState<MediaFile[]>([]);
    const [page, setPage] = useState(1);
    const [lastPage, setLastPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState<string | null>(null);
    const [selected, setSelected] = useState<MediaFile | null>(null);
    const fileRef = useRef<HTMLInputElement>(null);
    const type = imagesOnly ? 'images' : 'all';

    const { uploadFiles, busy, errors } = useLibraryUpload({
        imagesOnly,
        onUploaded: (file) => {
            setFiles((list) => [file, ...list]);
            setSelected(file);
        },
    });

    async function load(nextPage: number, query: string) {
        setLoading(true);
        setLoadError(null);

        try {
            const res = await sendJson(
                browse.url({ query: { q: query, type, page: nextPage } }),
                'GET',
            );

            if (!res.ok) {
                throw new Error();
            }

            const json: MediaPage = await res.json();
            setFiles((list) =>
                nextPage === 1 ? json.data : [...list, ...json.data],
            );
            setPage(json.meta.current_page);
            setLastPage(json.meta.last_page);
        } catch {
            setLoadError('Could not load files.');
        } finally {
            setLoading(false);
        }
    }

    // Search as you type, after a short pause.
    useEffect(() => {
        const timer = window.setTimeout(() => void load(1, q.trim()), 250);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    function choose() {
        if (selected) {
            onSelect(selected);
        }
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent
                className="flex max-h-[calc(100svh-2rem)] flex-col sm:max-w-3xl"
                onCloseAutoFocus={(e) => e.preventDefault()}
                onDragOver={(e) => e.preventDefault()}
                onDrop={(e) => {
                    e.preventDefault();

                    if (e.dataTransfer.files.length) {
                        void uploadFiles(e.dataTransfer.files);
                    }
                }}
            >
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        Reuse a file you already uploaded, or upload a new one.
                        You can also drop files here.
                    </DialogDescription>
                </DialogHeader>

                <div className="flex gap-2">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Search files…"
                            aria-label="Search files"
                            className="pl-8"
                        />
                    </div>
                    <input
                        ref={fileRef}
                        type="file"
                        multiple
                        accept={imagesOnly ? 'image/*' : LIBRARY_ACCEPT}
                        className="sr-only"
                        tabIndex={-1}
                        onChange={(e) => {
                            if (e.target.files?.length) {
                                void uploadFiles(e.target.files);
                            }

                            e.target.value = '';
                        }}
                    />
                    <Button
                        type="button"
                        variant="outline"
                        disabled={busy !== null}
                        onClick={() => fileRef.current?.click()}
                    >
                        {busy ? (
                            <>
                                <Loader2 className="animate-spin" /> {busy}
                            </>
                        ) : (
                            <>
                                <Upload /> Upload
                            </>
                        )}
                    </Button>
                </div>

                {errors.map((msg) => (
                    <p key={msg} className="text-xs text-destructive">
                        {msg}
                    </p>
                ))}

                <div className="-mx-1 min-h-48 flex-1 overflow-y-auto px-1 py-1">
                    {files.length > 0 && (
                        <MediaGrid
                            files={files}
                            selectedId={selected?.id}
                            onSelect={setSelected}
                            onActivate={onSelect}
                            className="md:grid-cols-4 lg:grid-cols-5"
                        />
                    )}

                    {!loading && files.length === 0 && !loadError && (
                        <p className="py-12 text-center text-sm text-muted-foreground">
                            {q.trim()
                                ? 'No files match your search.'
                                : 'No files yet. Upload one to get started.'}
                        </p>
                    )}
                    {loadError && (
                        <p className="py-6 text-center text-sm text-destructive">
                            {loadError}
                        </p>
                    )}
                    {loading && (
                        <p className="flex justify-center py-6 text-muted-foreground">
                            <Loader2 className="animate-spin" />
                        </p>
                    )}
                    {!loading && page < lastPage && (
                        <div className="flex justify-center pt-3">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => void load(page + 1, q.trim())}
                            >
                                Load more
                            </Button>
                        </div>
                    )}
                </div>

                <DialogFooter className="sm:items-center">
                    <span className="truncate text-xs text-muted-foreground sm:mr-auto">
                        {selected?.name}
                    </span>
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        onClick={choose}
                        disabled={!selected || busy !== null}
                    >
                        Use this file
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
