import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';

/**
 * Docs-specific title and slug. The article fields hard-code the blog address and article copy,
 * so the docs form cannot reuse them without changing the article components.
 */

export function DocTitleField({
    value,
    onChange,
    error,
    disabled,
}: {
    value: string;
    onChange: (value: string) => void;
    error?: string;
    disabled?: boolean;
}) {
    return (
        <div className="space-y-1.5">
            <Input
                id="title"
                aria-label="Title"
                aria-invalid={error ? true : undefined}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                placeholder="e.g. Export results to PDF"
                disabled={disabled}
                maxLength={200}
                className="h-auto border-0 bg-transparent px-0 py-1 text-3xl font-bold tracking-tight shadow-none placeholder:text-muted-foreground/60 focus-visible:ring-0 md:text-4xl dark:bg-transparent"
            />
            <InputError message={error} />
        </div>
    );
}

export function DocSlugField({
    value,
    onChange,
    isEdit,
    error,
    disabled,
}: {
    value: string;
    onChange: (value: string) => void;
    isEdit: boolean;
    error?: string;
    disabled?: boolean;
}) {
    return (
        <div className="space-y-1.5">
            <label htmlFor="slug" className="text-sm font-medium">
                Slug{' '}
                <span className="font-normal text-muted-foreground">
                    (optional)
                </span>
            </label>
            <Input
                id="slug"
                value={value}
                onChange={(e) =>
                    onChange(
                        e.target.value
                            .toLowerCase()
                            .replace(/[^a-z0-9-]/g, '-'),
                    )
                }
                placeholder="generated-from-title"
                aria-describedby="slug-help"
                aria-invalid={error ? true : undefined}
                className="h-8 font-mono text-sm"
                disabled={disabled}
            />
            <p id="slug-help" className="text-xs text-muted-foreground">
                {isEdit
                    ? 'Address under its product: /docs/<product>/<slug>. Changing it breaks existing links.'
                    : 'Address under its product, unique within that product. Generated from the title if empty.'}
            </p>
            <InputError message={error} />
        </div>
    );
}
