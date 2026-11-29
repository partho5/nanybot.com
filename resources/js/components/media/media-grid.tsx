import { FileText, ImageOff } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';
import type { MediaFile } from '@/types/media';

/** Thumbnail grid shared by the Files page and the picker. */
export default function MediaGrid({
    files,
    selectedId,
    onSelect,
    onActivate,
    className,
}: {
    files: MediaFile[];
    selectedId?: number | null;
    onSelect: (file: MediaFile) => void;
    /** Double-click: select and confirm in one go (the picker uses it). */
    onActivate?: (file: MediaFile) => void;
    className?: string;
}) {
    return (
        <ul
            className={cn(
                'grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5',
                className,
            )}
        >
            {files.map((file) => (
                <li key={file.id}>
                    <button
                        type="button"
                        onClick={() => onSelect(file)}
                        onDoubleClick={() => onActivate?.(file)}
                        aria-pressed={selectedId === file.id}
                        title={file.name}
                        className={cn(
                            'group flex w-full flex-col overflow-hidden rounded-md border bg-card text-left transition outline-none hover:border-foreground/40 focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            selectedId === file.id &&
                                'border-primary ring-2 ring-primary',
                        )}
                    >
                        <Thumb file={file} />
                        <span className="truncate px-2 py-1.5 text-xs">
                            {file.name}
                        </span>
                    </button>
                </li>
            ))}
        </ul>
    );
}

/** Square preview: the image, a document icon, or "Missing" when Cloudinary no longer has it. */
function Thumb({ file }: { file: MediaFile }) {
    const [broken, setBroken] = useState(false);

    return (
        <span className="flex aspect-square w-full items-center justify-center bg-muted/40">
            {file.thumb_url && !broken ? (
                <img
                    src={file.thumb_url}
                    alt={file.alt ?? ''}
                    loading="lazy"
                    onError={() => setBroken(true)}
                    className="size-full object-cover"
                />
            ) : (
                <span className="flex flex-col items-center gap-1 text-muted-foreground">
                    {broken ? (
                        <ImageOff className="size-8" />
                    ) : (
                        <FileText className="size-8" />
                    )}
                    <span className="text-[11px] font-medium uppercase">
                        {broken ? 'Missing' : (file.format ?? 'file')}
                    </span>
                </span>
            )}
        </span>
    );
}
