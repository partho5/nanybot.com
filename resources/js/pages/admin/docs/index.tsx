import { Head, Link, router } from '@inertiajs/react';
import { BookOpen, ExternalLink, FolderTree, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import EmptyState, { focusField } from '@/components/admin/empty-state';
import AddCategoryForm from '@/components/docs/add-category-form';
import CategorySection from '@/components/docs/category-section';
import { moveId } from '@/components/docs/order';
import ProductDialog from '@/components/docs/product-dialog';
import FlashMessages from '@/components/flash-messages';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { index } from '@/routes/admin/docs';
import { reorder as reorderCategories } from '@/routes/admin/docs/categories';
import type { BreadcrumbItem } from '@/types';
import type {
    DocCategoryRow,
    DocProductRow,
    SoftwareCategoryOption,
} from '@/types/docs';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Docs', href: index() }];

type Props = {
    products: DocProductRow[];
    selectedProductId: number | null;
    categories: DocCategoryRow[];
    softwareCategories: SoftwareCategoryOption[];
};

export default function DocsIndex({
    products,
    selectedProductId,
    categories,
    softwareCategories,
}: Props) {
    const selected =
        products.find((product) => product.id === selectedProductId) ?? null;

    const [dialog, setDialog] = useState<{
        open: boolean;
        editing: boolean;
    }>({ open: false, editing: false });

    function openDialog(editing: boolean) {
        setDialog({ open: true, editing });
    }

    function moveCategory(category: DocCategoryRow, delta: -1 | 1) {
        if (!selected) {
            return;
        }

        const ids = moveId(
            categories.map((c) => c.id),
            category.id,
            delta,
        );

        if (ids) {
            router.post(
                reorderCategories(),
                { doc_product_id: selected.id, ids },
                { preserveScroll: true },
            );
        }
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Docs" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <FlashMessages />
                <Heading
                    title="Docs"
                    description="Product documentation: products, their categories and pages. Anyone can read visible products; only admins edit."
                />

                <section aria-label="Products" className="space-y-3">
                    <nav
                        aria-label="Choose a product"
                        className="flex flex-wrap items-center gap-2"
                    >
                        {products.map((product) => {
                            const active = product.id === selected?.id;

                            return (
                                <Link
                                    key={product.id}
                                    href={index({
                                        query: { product: product.id },
                                    })}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                        active
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'bg-card hover:bg-accent hover:text-accent-foreground',
                                    )}
                                >
                                    {product.name}
                                    {!product.is_visible && (
                                        <Badge
                                            variant="outline"
                                            className={cn(
                                                active &&
                                                    'border-primary-foreground/40 text-primary-foreground',
                                            )}
                                        >
                                            Hidden
                                        </Badge>
                                    )}
                                </Link>
                            );
                        })}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => openDialog(false)}
                        >
                            <Plus /> Add product
                        </Button>
                        {selected && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => openDialog(true)}
                            >
                                <Pencil /> Edit product
                            </Button>
                        )}
                    </nav>

                    {selected && (
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
                            {selected.version && (
                                <Badge variant="secondary">
                                    v{selected.version}
                                </Badge>
                            )}
                            {selected.public_url ? (
                                <a
                                    href={selected.public_url}
                                    target="_blank"
                                    rel="noopener"
                                    className="inline-flex items-center gap-1 underline underline-offset-4 hover:text-foreground"
                                >
                                    View public docs{' '}
                                    <ExternalLink className="size-3.5" />
                                    <span className="sr-only">
                                        (opens in a new tab)
                                    </span>
                                </a>
                            ) : (
                                <span>
                                    Hidden: not listed on /docs and its pages
                                    return 404.
                                </span>
                            )}
                        </div>
                    )}
                </section>

                {products.length === 0 && (
                    <EmptyState
                        icon={BookOpen}
                        message="No products yet. Each product gets its own docs site, with its own categories, pages and search."
                        action={
                            <Button onClick={() => openDialog(false)}>
                                <Plus /> Add your first product
                            </Button>
                        }
                    />
                )}

                {selected && categories.length === 0 && (
                    <EmptyState
                        icon={FolderTree}
                        message={`${selected.name} has no categories yet. Add a category first, then its pages.`}
                        action={
                            <Button onClick={() => focusField('category-name')}>
                                <Plus /> Add a category
                            </Button>
                        }
                    />
                )}

                {selected && categories.length > 0 && (
                    <div className="space-y-4">
                        {categories.map((category, position) => (
                            <CategorySection
                                key={category.id}
                                category={category}
                                productId={selected.id}
                                isFirst={position === 0}
                                isLast={position === categories.length - 1}
                                onMove={(delta) =>
                                    moveCategory(category, delta)
                                }
                            />
                        ))}
                    </div>
                )}

                {selected && (
                    <AddCategoryForm
                        key={selected.id}
                        productId={selected.id}
                    />
                )}
            </div>

            <ProductDialog
                product={dialog.editing ? (selected ?? undefined) : undefined}
                softwareCategories={softwareCategories}
                open={dialog.open}
                onOpenChange={(open) =>
                    setDialog((current) => ({ ...current, open }))
                }
            />
        </AppLayout>
    );
}
