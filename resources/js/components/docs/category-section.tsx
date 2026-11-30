import { Link, router, useForm } from '@inertiajs/react';
import {
    ChevronDown,
    ChevronUp,
    ExternalLink,
    Eye,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { timeAgo } from '@/components/article/form-utils';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, update } from '@/routes/admin/docs/categories';
import { create, reorder as reorderPages } from '@/routes/admin/docs/pages';
import type { DocCategoryRow, DocPageRow } from '@/types/docs';
import { moveId } from './order';

type MoveHandler = (delta: -1 | 1) => void;

function absoluteDate(iso: string | null): string | undefined {
    return iso ? new Date(iso).toLocaleString() : undefined;
}

function MoveButtons({
    label,
    isFirst,
    isLast,
    onMove,
}: {
    label: string;
    isFirst: boolean;
    isLast: boolean;
    onMove: MoveHandler;
}) {
    return (
        <span className="flex shrink-0 flex-col">
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="size-7"
                aria-label={`Move ${label} up`}
                title={`Move ${label} up`}
                disabled={isFirst}
                onClick={() => onMove(-1)}
            >
                <ChevronUp />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="size-7"
                aria-label={`Move ${label} down`}
                title={`Move ${label} down`}
                disabled={isLast}
                onClick={() => onMove(1)}
            >
                <ChevronDown />
            </Button>
        </span>
    );
}

function PageRow({
    page,
    isFirst,
    isLast,
    onMove,
}: {
    page: DocPageRow;
    isFirst: boolean;
    isLast: boolean;
    onMove: MoveHandler;
}) {
    const published = page.status === 'published';

    return (
        <li className="flex items-center gap-2 px-4 py-3">
            <div className="min-w-0 flex-1 space-y-1">
                <p className="truncate font-medium">
                    <Link
                        href={page.edit_url}
                        className="hover:underline focus-visible:underline focus-visible:outline-none"
                    >
                        {page.title}
                    </Link>
                </p>
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                    <Badge variant={published ? 'default' : 'secondary'}>
                        {published ? 'Published' : 'Draft'}
                    </Badge>
                    {page.show_on_home && <Badge variant="outline">Home</Badge>}
                    <span
                        className="min-w-0 truncate font-mono"
                        title={`/${page.slug}`}
                    >
                        /{page.slug}
                    </span>
                    {page.updated_at && (
                        <span title={absoluteDate(page.updated_at)}>
                            Updated {timeAgo(page.updated_at)}
                        </span>
                    )}
                </div>
            </div>

            <div className="flex shrink-0 items-center gap-1">
                <Button asChild variant="ghost" size="sm" className="px-2">
                    <Link href={page.edit_url}>
                        <Pencil />
                        <span className="hidden md:inline">Edit</span>
                        <span className="sr-only md:hidden">
                            Edit {page.title}
                        </span>
                    </Link>
                </Button>
                <Button asChild variant="ghost" size="sm" className="px-2">
                    <a
                        href={page.preview_url}
                        target="_blank"
                        rel="noopener"
                        aria-label={`Preview ${page.title} (opens in a new tab)`}
                    >
                        <Eye />
                        <span className="hidden md:inline">Preview</span>
                    </a>
                </Button>
                {page.public_url && (
                    <Button asChild variant="ghost" size="sm" className="px-2">
                        <a
                            href={page.public_url}
                            target="_blank"
                            rel="noopener"
                            aria-label={`View ${page.title} (opens in a new tab)`}
                        >
                            <ExternalLink />
                            <span className="hidden md:inline">View</span>
                        </a>
                    </Button>
                )}
                <MoveButtons
                    label={`page ${page.title}`}
                    isFirst={isFirst}
                    isLast={isLast}
                    onMove={onMove}
                />
            </div>
        </li>
    );
}

function CategoryEditForm({
    category,
    onDone,
    onCancel,
}: {
    category: DocCategoryRow;
    onDone: () => void;
    onCancel: () => void;
}) {
    const form = useForm({
        name: category.name,
        slug: category.slug,
        description: category.description ?? '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();

        form.submit(update(category.id), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    }

    return (
        <form
            onSubmit={submit}
            className="grid gap-3 border-b bg-muted/30 p-4 sm:grid-cols-3"
        >
            <div className="grid gap-1.5">
                <Label htmlFor={`category-name-${category.id}`}>Name</Label>
                <Input
                    id={`category-name-${category.id}`}
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                    required
                    maxLength={120}
                    aria-invalid={form.errors.name ? true : undefined}
                />
                {form.errors.name && (
                    <p className="text-sm text-red-600 dark:text-red-400">
                        {form.errors.name}
                    </p>
                )}
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor={`category-slug-${category.id}`}>Slug</Label>
                <Input
                    id={`category-slug-${category.id}`}
                    value={form.data.slug}
                    onChange={(e) =>
                        form.setData(
                            'slug',
                            e.target.value
                                .toLowerCase()
                                .replace(/[^a-z0-9-]/g, '-'),
                        )
                    }
                    className="font-mono text-sm"
                    aria-invalid={form.errors.slug ? true : undefined}
                />
                {form.errors.slug && (
                    <p className="text-sm text-red-600 dark:text-red-400">
                        {form.errors.slug}
                    </p>
                )}
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor={`category-description-${category.id}`}>
                    Description
                </Label>
                <Input
                    id={`category-description-${category.id}`}
                    value={form.data.description}
                    onChange={(e) =>
                        form.setData('description', e.target.value)
                    }
                    maxLength={300}
                />
                {form.errors.description && (
                    <p className="text-sm text-red-600 dark:text-red-400">
                        {form.errors.description}
                    </p>
                )}
            </div>
            <div className="flex gap-2 sm:col-span-3">
                <Button type="submit" size="sm" disabled={form.processing}>
                    {form.processing ? 'Saving…' : 'Save category'}
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onClick={onCancel}
                >
                    Cancel
                </Button>
            </div>
        </form>
    );
}

export default function CategorySection({
    category,
    productId,
    isFirst,
    isLast,
    onMove,
}: {
    category: DocCategoryRow;
    productId: number;
    isFirst: boolean;
    isLast: boolean;
    onMove: MoveHandler;
}) {
    const [editing, setEditing] = useState(false);
    const pageIds = category.pages.map((page) => page.id);

    function movePage(page: DocPageRow, delta: -1 | 1) {
        const ids = moveId(pageIds, page.id, delta);

        if (ids) {
            router.post(
                reorderPages(),
                { doc_category_id: category.id, ids },
                { preserveScroll: true },
            );
        }
    }

    function remove() {
        const count = category.pages.length;
        const detail =
            count > 0
                ? ` It has ${count} page${count === 1 ? '' : 's'}; move or delete them first.`
                : '';

        if (
            window.confirm(`Delete the category "${category.name}"?${detail}`)
        ) {
            router.delete(destroy(category.id), { preserveScroll: true });
        }
    }

    return (
        <section
            aria-label={`Category ${category.name}`}
            className="overflow-hidden rounded-xl border bg-card"
        >
            <header className="flex items-start gap-3 border-b p-4">
                <MoveButtons
                    label={`category ${category.name}`}
                    isFirst={isFirst}
                    isLast={isLast}
                    onMove={onMove}
                />
                <div className="min-w-0 flex-1">
                    <h3 className="truncate font-semibold">{category.name}</h3>
                    <p className="text-sm text-muted-foreground">
                        {category.description ||
                            `${category.pages.length} page${category.pages.length === 1 ? '' : 's'}`}
                    </p>
                </div>
                <div className="flex shrink-0 gap-1">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label={`Edit category ${category.name}`}
                        title="Edit category"
                        aria-expanded={editing}
                        onClick={() => setEditing((open) => !open)}
                    >
                        <Pencil />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label={`Delete category ${category.name}`}
                        title="Delete category"
                        onClick={remove}
                        className="text-destructive hover:text-destructive"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </header>

            {editing && (
                <CategoryEditForm
                    category={category}
                    onDone={() => setEditing(false)}
                    onCancel={() => setEditing(false)}
                />
            )}

            {category.pages.length === 0 ? (
                <p className="px-4 py-6 text-center text-sm text-muted-foreground">
                    No pages yet.
                </p>
            ) : (
                <ul className="divide-y">
                    {category.pages.map((page, index) => (
                        <PageRow
                            key={page.id}
                            page={page}
                            isFirst={index === 0}
                            isLast={index === category.pages.length - 1}
                            onMove={(delta) => movePage(page, delta)}
                        />
                    ))}
                </ul>
            )}

            <div className="border-t p-3">
                <Button asChild variant="outline" size="sm">
                    <Link
                        href={create({
                            query: {
                                product: productId,
                                category: category.id,
                            },
                        })}
                    >
                        <Plus /> Add page
                    </Link>
                </Button>
            </div>
        </section>
    );
}
