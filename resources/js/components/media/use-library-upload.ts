import { useState } from 'react';
import { uploadToLibrary } from '@/lib/cloudinary';
import type { MediaFile } from '@/types/media';

/** Uploads files one by one into the Files library, collecting per-file errors. */
export function useLibraryUpload({
    imagesOnly = false,
    onUploaded,
}: {
    imagesOnly?: boolean;
    onUploaded?: (file: MediaFile) => void;
} = {}) {
    const [busy, setBusy] = useState<string | null>(null);
    const [errors, setErrors] = useState<string[]>([]);

    async function uploadFiles(files: FileList | File[]): Promise<MediaFile[]> {
        const list = Array.from(files);
        const done: MediaFile[] = [];
        const failed: string[] = [];

        for (const [i, file] of list.entries()) {
            if (imagesOnly && !file.type.startsWith('image/')) {
                failed.push(`${file.name}: only images can be used here.`);
                continue;
            }

            setBusy(
                list.length > 1
                    ? `Uploading ${i + 1} of ${list.length}…`
                    : 'Uploading…',
            );

            try {
                const media = await uploadToLibrary(file, { imagesOnly });
                done.push(media);
                onUploaded?.(media);
            } catch (e) {
                failed.push(
                    `${file.name}: ${e instanceof Error ? e.message : 'upload failed'}`,
                );
            }
        }

        setBusy(null);
        setErrors(failed);

        return done;
    }

    return { uploadFiles, busy, errors, clearErrors: () => setErrors([]) };
}
