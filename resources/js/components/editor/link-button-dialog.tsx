import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { LinkButtonAttrs } from '@/extensions/link-button-extension';
import { DEFAULT_LINK_BUTTON_COLOR, LINK_BUTTON_COLORS } from './block-palette';
import type { LinkButtonAlign, LinkButtonColorKey } from './block-palette';

type Props = {
    /** Present when editing a button that is already in the article. */
    initial: LinkButtonAttrs | null;
    onSubmit: (attrs: LinkButtonAttrs) => void;
    onRemove: () => void;
    onClose: () => void;
};

/** Only http, https, mailto and relative URLs. Returns an error message, or null when fine. */
function validateUrl(raw: string): string | null {
    const url = raw.trim();

    if (!url) {
        return 'Enter a URL.';
    }

    // eslint-disable-next-line no-control-regex
    if (/[\s\u0000-\u001f]/.test(url)) {
        return 'The URL cannot contain spaces.';
    }

    const scheme = url.match(/^([a-z][a-z0-9+.-]*):/i)?.[1]?.toLowerCase();

    if (scheme && !['http', 'https', 'mailto'].includes(scheme)) {
        return 'Use an http(s) or mailto: link, or a relative path.';
    }

    if (scheme === 'http' || scheme === 'https') {
        try {
            new URL(url);
        } catch {
            return 'That does not look like a valid URL.';
        }
    }

    return null;
}

const ALIGNMENTS: { value: LinkButtonAlign; label: string }[] = [
    { value: 'left', label: 'Left' },
    { value: 'center', label: 'Center' },
];

/** Insert or edit a link button. A modal, like the image dialog. */
export default function LinkButtonDialog({
    initial,
    onSubmit,
    onRemove,
    onClose,
}: Props) {
    const editing = initial !== null;
    const [text, setText] = useState(initial?.text ?? '');
    const [href, setHref] = useState(initial?.href ?? '');
    const [variant, setVariant] = useState<LinkButtonColorKey>(
        initial?.variant ?? DEFAULT_LINK_BUTTON_COLOR,
    );
    const [align, setAlign] = useState<LinkButtonAlign>(
        initial?.align ?? 'left',
    );
    // New buttons open in a new tab by default; editing keeps the button's own setting.
    const [newTab, setNewTab] = useState(initial ? initial.newTab : true);
    const [error, setError] = useState<string | null>(null);

    function changeHref(value: string) {
        setHref(value);
        setError(null);
    }

    function submit() {
        const label = text.trim();
        const url = href.trim();

        if (!label) {
            setError('Enter the button text.');

            return;
        }

        const problem = validateUrl(url);

        if (problem) {
            setError(problem);

            return;
        }

        onSubmit({ text: label, href: url, variant, align, newTab });
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent
                className="max-h-[calc(100svh-2rem)] overflow-y-auto"
                // Keep focus out of the editor until we are done, then hand it back.
                onCloseAutoFocus={(e) => e.preventDefault()}
            >
                <DialogHeader>
                    <DialogTitle>
                        {editing ? 'Edit link button' : 'Insert link button'}
                    </DialogTitle>
                    <DialogDescription>
                        A button that links to another page. It goes on its own
                        line below the current paragraph.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="lb-text">Button text</Label>
                        <Input
                            id="lb-text"
                            placeholder="Useful Links"
                            value={text}
                            autoFocus
                            onChange={(e) => {
                                setText(e.target.value);
                                setError(null);
                            }}
                            onKeyDown={(e) => e.key === 'Enter' && submit()}
                        />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="lb-url">URL</Label>
                        <Input
                            id="lb-url"
                            placeholder="https://… or /docs/page"
                            value={href}
                            onChange={(e) => changeHref(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && submit()}
                        />
                    </div>

                    <div className="grid gap-1.5">
                        <Label>Colour</Label>
                        <div className="flex flex-wrap gap-2">
                            {(
                                Object.keys(
                                    LINK_BUTTON_COLORS,
                                ) as LinkButtonColorKey[]
                            ).map((key) => {
                                const { label, hex } = LINK_BUTTON_COLORS[key];
                                const active = key === variant;

                                return (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() => setVariant(key)}
                                        title={label}
                                        aria-label={label}
                                        aria-pressed={active}
                                        className="size-7 rounded-full border border-border shadow-sm outline-offset-2 focus-visible:outline-2 focus-visible:outline-ring"
                                        style={{
                                            background: hex,
                                            outline: active
                                                ? '2px solid var(--ring)'
                                                : undefined,
                                        }}
                                    />
                                );
                            })}
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label>Alignment</Label>
                        <div className="flex gap-2">
                            {ALIGNMENTS.map(({ value, label }) => (
                                <Button
                                    key={value}
                                    type="button"
                                    size="sm"
                                    variant={
                                        align === value ? 'default' : 'outline'
                                    }
                                    aria-pressed={align === value}
                                    onClick={() => setAlign(value)}
                                >
                                    {label}
                                </Button>
                            ))}
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="lb-newtab"
                            checked={newTab}
                            onCheckedChange={(checked) =>
                                setNewTab(checked === true)
                            }
                        />
                        <Label htmlFor="lb-newtab">Open in new tab</Label>
                    </div>

                    <div className="grid gap-1.5">
                        <Label>Preview</Label>
                        <div
                            className="rounded-md border bg-muted/30 p-3"
                            style={{ textAlign: align }}
                        >
                            <span
                                className="inline-block rounded-full px-6 py-2.5 text-sm font-bold text-white"
                                style={{
                                    background: LINK_BUTTON_COLORS[variant].hex,
                                }}
                            >
                                {text.trim() || 'Button text'}
                            </span>
                        </div>
                    </div>

                    {error && (
                        <p className="text-xs text-destructive">{error}</p>
                    )}
                </div>

                <DialogFooter className="sm:items-center">
                    {editing && (
                        <Button
                            type="button"
                            variant="ghost"
                            className="text-destructive hover:text-destructive sm:mr-auto"
                            onClick={onRemove}
                        >
                            <Trash2 /> Remove button
                        </Button>
                    )}
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button type="button" onClick={submit}>
                        {editing ? 'Save' : 'Insert'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
