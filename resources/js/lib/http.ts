/** Laravel's XSRF-TOKEN cookie, sent back as a header on same-origin JSON requests. */
export function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/** Same-origin JSON request with the XSRF header (for endpoints that answer with JSON, not Inertia). */
export function sendJson(
    url: string,
    method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    body?: unknown,
): Promise<Response> {
    return fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        credentials: 'same-origin',
        body: body === undefined ? undefined : JSON.stringify(body),
    });
}

/** First validation message (422) or the server's message, for short status text. */
export async function errorMessage(res: Response): Promise<string> {
    try {
        const json = await res.json();
        const first = json?.errors
            ? (Object.values(json.errors)[0] as string[] | undefined)?.[0]
            : undefined;

        return first ?? json?.message ?? `Request failed (${res.status})`;
    } catch {
        return `Request failed (${res.status})`;
    }
}
