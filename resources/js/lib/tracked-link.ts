export type TrackedLinkInput = {
    url: string;
    source: string;
    medium: string;
    campaign: string;
};

export type TrackedLinkResult =
    { link: string } | { error: string; field: 'url' | 'source' };

const TAGS = ['utm_source', 'utm_medium', 'utm_campaign'] as const;

/** The decoded name of a raw `name=value` query pair. */
function decodeName(raw: string): string {
    try {
        return decodeURIComponent(raw.split('=')[0]);
    } catch {
        return raw.split('=')[0];
    }
}

/**
 * Builds a tracked link. Values are used as typed (only outer spaces are
 * trimmed, case is kept) and URL-encoded. Empty medium and campaign are left
 * out. Other query parameters and a `#hash` of the URL stay as they were.
 * A Google Play details URL gets ONE `referrer` parameter holding the tags.
 */
export function buildTrackedLink(input: TrackedLinkInput): TrackedLinkResult {
    const base = input.url.trim();
    const source = input.source.trim();
    const medium = input.medium.trim();
    const campaign = input.campaign.trim();

    let parsed: URL;

    try {
        parsed = new URL(base);
    } catch {
        return {
            field: 'url',
            error: 'Enter a full link that starts with https:// or http://',
        };
    }

    if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') {
        return {
            field: 'url',
            error: 'Enter a full link that starts with https:// or http://',
        };
    }

    if (source === '') {
        return { field: 'source', error: 'UTM source is required.' };
    }

    const values: Record<(typeof TAGS)[number], string> = {
        utm_source: source,
        utm_medium: medium,
        utm_campaign: campaign,
    };
    const tags = TAGS.filter((name) => values[name] !== '').map(
        (name) => `${name}=${encodeURIComponent(values[name])}`,
    );

    const isPlay =
        parsed.hostname === 'play.google.com' &&
        parsed.pathname.startsWith('/store/apps/details');

    // The new parameters. On Google Play they travel inside one `referrer`.
    const added = isPlay
        ? [`referrer=${encodeURIComponent(tags.join('&'))}`]
        : tags;
    const replaced: string[] = isPlay ? ['referrer'] : [...TAGS];

    // Cut the typed text by hand so everything else stays exactly as typed.
    const hashAt = base.indexOf('#');
    const hash = hashAt === -1 ? '' : base.slice(hashAt);
    const beforeHash = hashAt === -1 ? base : base.slice(0, hashAt);
    const queryAt = beforeHash.indexOf('?');
    const path = queryAt === -1 ? beforeHash : beforeHash.slice(0, queryAt);
    const kept =
        queryAt === -1
            ? []
            : beforeHash
                  .slice(queryAt + 1)
                  .split('&')
                  .filter(
                      (pair) =>
                          pair !== '' && !replaced.includes(decodeName(pair)),
                  );

    return { link: `${path}?${[...kept, ...added].join('&')}${hash}` };
}
