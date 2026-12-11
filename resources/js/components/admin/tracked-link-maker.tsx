import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { buildTrackedLink } from '@/lib/tracked-link';

type FieldError = { field: 'url' | 'source'; error: string } | null;

/**
 * Makes a link with UTM tags. Nothing is stored by us: the browser's own form
 * history suggests earlier values, so this is a real, autocomplete-on form.
 */
export default function TrackedLinkMaker() {
    const [link, setLink] = useState('');
    const [problem, setProblem] = useState<FieldError>(null);
    const [copied, copy] = useClipboard();

    function generate(e: React.FormEvent<HTMLFormElement>) {
        // Do NOT call e.preventDefault() here, and do not remove the iframe.
        // Chrome and Firefox save form history only when a form is really
        // submitted. The form submits (GET, about:blank) into the hidden
        // iframe, so the admin page stays where it is, and this handler only
        // builds the link. React and Inertia do not intercept a plain <form>.
        const data = new FormData(e.currentTarget);
        const result = buildTrackedLink({
            url: String(data.get('utm_url') ?? ''),
            source: String(data.get('utm_source') ?? ''),
            medium: String(data.get('utm_medium') ?? ''),
            campaign: String(data.get('utm_campaign') ?? ''),
        });

        if ('link' in result) {
            setProblem(null);
            setLink(result.link);
        } else {
            setProblem(result);
            setLink('');
        }
    }

    const isCopied = link !== '' && copied === link;

    return (
        <section aria-labelledby="link-maker-title" className="space-y-3">
            <h2 id="link-maker-title" className="text-sm font-semibold">
                Tracked link maker
            </h2>

            <iframe
                name="utm-form-target"
                title="Form history helper"
                tabIndex={-1}
                aria-hidden="true"
                className="hidden"
            />

            <form
                method="get"
                action="about:blank"
                target="utm-form-target"
                autoComplete="on"
                noValidate
                onSubmit={generate}
                className="space-y-4 rounded-xl border bg-card p-4"
                data-testid="link-maker-form"
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="grid gap-2 sm:col-span-2">
                        <Label htmlFor="utm_url">URL</Label>
                        <Input
                            id="utm_url"
                            name="utm_url"
                            type="text"
                            inputMode="url"
                            autoComplete="on"
                            autoCapitalize="none"
                            spellCheck={false}
                            defaultValue="https://nanybot.com/"
                            aria-invalid={problem?.field === 'url'}
                            aria-describedby={
                                problem?.field === 'url'
                                    ? 'utm_url_error'
                                    : undefined
                            }
                            data-testid="link-maker-url"
                        />
                        {problem?.field === 'url' && (
                            <p
                                id="utm_url_error"
                                role="alert"
                                className="text-sm text-destructive"
                                data-testid="link-maker-url-error"
                            >
                                {problem.error}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="utm_source">UTM source</Label>
                        <Input
                            id="utm_source"
                            name="utm_source"
                            type="text"
                            autoComplete="on"
                            autoCapitalize="none"
                            spellCheck={false}
                            placeholder="facebook"
                            aria-required="true"
                            aria-invalid={problem?.field === 'source'}
                            aria-describedby={
                                problem?.field === 'source'
                                    ? 'utm_source_error'
                                    : undefined
                            }
                            data-testid="link-maker-source"
                        />
                        {problem?.field === 'source' && (
                            <p
                                id="utm_source_error"
                                role="alert"
                                className="text-sm text-destructive"
                                data-testid="link-maker-source-error"
                            >
                                {problem.error}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="utm_medium">
                            UTM medium (optional)
                        </Label>
                        <Input
                            id="utm_medium"
                            name="utm_medium"
                            type="text"
                            autoComplete="on"
                            autoCapitalize="none"
                            spellCheck={false}
                            placeholder="post"
                            data-testid="link-maker-medium"
                        />
                    </div>

                    <div className="grid gap-2 sm:col-span-2">
                        <Label htmlFor="utm_campaign">
                            UTM campaign (optional)
                        </Label>
                        <Input
                            id="utm_campaign"
                            name="utm_campaign"
                            type="text"
                            autoComplete="on"
                            autoCapitalize="none"
                            spellCheck={false}
                            placeholder="dec-launch"
                            data-testid="link-maker-campaign"
                        />
                    </div>
                </div>

                <Button type="submit" data-testid="link-maker-generate">
                    Generate link
                </Button>

                {link !== '' && (
                    <div className="grid gap-2">
                        <Label htmlFor="utm_output">Your link</Label>
                        <div className="flex gap-2">
                            <Input
                                id="utm_output"
                                type="text"
                                readOnly
                                value={link}
                                onFocus={(e) => e.currentTarget.select()}
                                className="font-mono text-xs"
                                data-testid="link-maker-output"
                            />
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => copy(link)}
                                data-testid="link-maker-copy"
                            >
                                {isCopied ? <Check /> : <Copy />}
                                {isCopied ? 'Copied' : 'Copy'}
                            </Button>
                        </div>
                        <p className="sr-only" role="status">
                            {isCopied ? 'Copied' : ''}
                        </p>
                    </div>
                )}
            </form>
        </section>
    );
}
