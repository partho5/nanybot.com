import { errorMessage, sendJson, xsrfToken } from '@/lib/http';
import type { MediaFile } from '@/types/media';

export interface CloudinaryUpload {
    secure_url: string;
    public_id: string;
    version: number;
    signature: string;
    resource_type: string;
    format?: string;
    original_filename?: string;
    bytes?: number;
    width?: number;
    height?: number;
}

/** Images plus common documents the Files library accepts. */
export const LIBRARY_ACCEPT =
    'image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip';

export const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;

/**
 * Upload through the signed preset: the server signs, the browser sends the
 * file straight to Cloudinary. `auto` lets documents through as raw files.
 */
async function upload(
    file: File,
    resource: 'image' | 'auto',
): Promise<CloudinaryUpload> {
    if (file.size > MAX_UPLOAD_BYTES) {
        throw new Error('File is larger than 10 MB.');
    }

    const signRes = await fetch('/admin/uploads/sign', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
        credentials: 'same-origin',
    });

    if (!signRes.ok) {
        throw new Error('Could not sign upload');
    }

    const sig = await signRes.json();
    const formData = new FormData();
    formData.append('file', file);
    formData.append('api_key', sig.api_key);
    formData.append('timestamp', String(sig.timestamp));
    formData.append('signature', sig.signature);
    formData.append('upload_preset', sig.upload_preset);
    formData.append('folder', sig.folder);

    const res = await fetch(
        `https://api.cloudinary.com/v1_1/${sig.cloud_name}/${resource}/upload`,
        { method: 'POST', body: formData },
    );

    if (!res.ok) {
        let message = 'Upload failed';

        try {
            message = (await res.json())?.error?.message ?? message;
        } catch {
            // keep the generic message
        }

        throw new Error(message);
    }

    return res.json();
}

/** Upload an image without adding it to the Files library (avatars). */
export function uploadImage(file: File): Promise<CloudinaryUpload> {
    return upload(file, 'image');
}

/** Upload any accepted file and add it to the Files library. */
export async function uploadToLibrary(
    file: File,
    { imagesOnly = false }: { imagesOnly?: boolean } = {},
): Promise<MediaFile> {
    const data = await upload(file, imagesOnly ? 'image' : 'auto');
    const res = await sendJson('/admin/files', 'POST', {
        public_id: data.public_id,
        version: data.version,
        signature: data.signature,
        resource_type: data.resource_type,
        secure_url: data.secure_url,
        format: data.format ?? null,
        // Cloudinary drops the extension; keep the name the author knows.
        original_filename:
            data.original_filename ?? file.name.replace(/\.[^.]+$/, ''),
        bytes: data.bytes ?? file.size,
        width: data.width ?? null,
        height: data.height ?? null,
    });

    if (!res.ok) {
        throw new Error(await errorMessage(res));
    }

    return res.json();
}

export function formatBytes(bytes: number | null): string {
    if (bytes === null) {
        return '';
    }

    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
