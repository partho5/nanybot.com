/**
 * Callout + section block palette: the neutral + red-accent colours the public blog uses
 * (resources/css/blog.css). Stored variant names are kept so existing content
 * needs no migration; only labels and colours changed. Colours are the
 * --blk-* vars from resources/css/app.css, which also switch for dark mode.
 */
export const CALLOUT_VARIANTS = {
    purple: {
        label: 'Note',
        rule: 'var(--blk-ink)',
        bg: 'var(--blk-soft)',
        outline: false,
    },
    amber: {
        label: 'Red',
        rule: 'var(--blk-brand)',
        bg: 'var(--blk-brand-tint)',
        outline: false,
    },
    teal: {
        label: 'Outline',
        rule: 'var(--blk-ink)',
        bg: 'transparent',
        outline: true,
    },
    green: {
        label: 'Tip',
        rule: 'var(--blk-ok)',
        bg: 'var(--blk-soft)',
        outline: false,
    },
} as const;

export type CalloutVariantKey = keyof typeof CALLOUT_VARIANTS;

export const SECTION_VARIANTS = {
    'hero-dark': {
        label: 'Ink',
        bg: 'var(--blk-panel)',
        text: 'var(--blk-panel-fg)',
        border: 'none',
        edge: 'inset 0 0 0 1px var(--blk-panel-edge)',
        topRule: false,
        accent: 'color-mix(in srgb, var(--blk-panel-fg) 70%, transparent)',
    },
    'hero-light': {
        label: 'Ink + red',
        bg: 'var(--blk-panel)',
        text: 'var(--blk-panel-fg)',
        border: 'none',
        edge: 'inset 0 0 0 1px var(--blk-panel-edge)',
        topRule: true,
        accent: 'color-mix(in srgb, var(--blk-panel-fg) 70%, transparent)',
    },
    accent: {
        label: 'Soft',
        bg: 'var(--blk-soft)',
        text: 'var(--blk-ink)',
        border: 'none',
        edge: 'none',
        topRule: false,
        accent: 'var(--blk-muted)',
    },
    bordered: {
        label: 'Outline',
        bg: 'transparent',
        text: 'var(--blk-ink)',
        border: '1px solid var(--blk-ink)',
        edge: 'none',
        topRule: false,
        accent: 'var(--blk-muted)',
    },
} as const;

export type SectionVariantKey = keyof typeof SECTION_VARIANTS;

export const BLOCK_MONO =
    "'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace";

/**
 * Link button fills: standard colours that all carry white text. The stored
 * `data-variant` is the key; the same hex values live in the CSS for the editor
 * (app.css), the blog (blog.css) and docs (docs.css). Keep the four in sync.
 */
export const LINK_BUTTON_COLORS = {
    cyan: { label: 'Cyan', hex: '#00B4DC' },
    blue: { label: 'Blue', hex: '#2563EB' },
    green: { label: 'Green', hex: '#15803D' },
    red: { label: 'Red', hex: '#DC2626' },
    orange: { label: 'Orange', hex: '#C2410C' },
    purple: { label: 'Purple', hex: '#7C3AED' },
    gray: { label: 'Gray', hex: '#4B5563' },
    black: { label: 'Black', hex: '#111111' },
} as const;

export type LinkButtonColorKey = keyof typeof LINK_BUTTON_COLORS;

export type LinkButtonAlign = 'left' | 'center';

export const DEFAULT_LINK_BUTTON_COLOR: LinkButtonColorKey = 'cyan';
