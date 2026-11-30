import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import NativeSelect from '@/components/admin/native-select';
import Counter from '@/components/article/counter';
import { TEXTAREA, slugify } from '@/components/article/form-utils';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, update } from '@/routes/admin/docs/products';
import type { DocProductRow, SoftwareCategoryOption } from '@/types/docs';

type Props = {
    /** Set to edit that product; omitted to add one. */
    product?: DocProductRow;
    /** Options of the Software category select. */
    softwareCategories: SoftwareCategoryOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type ProductFormData = {
    name: string;
    slug: string;
    description: string;
    intro: string;
    version: string;
    website_url: string;
    application_category: string;
    operating_system: string;
    is_visible: boolean;
};

/**
 * Mounted inside the dialog content, so Radix unmounts it on close and every opening starts from
 * the product's current values.
 */
function ProductForm({
    product,
    softwareCategories,
    onDone,
}: {
    product?: DocProductRow;
    softwareCategories: SoftwareCategoryOption[];
    onDone: () => void;
}) {
    const isEdit = Boolean(product);

    const form = useForm<ProductFormData>({
        name: product?.name ?? '',
        slug: product?.slug ?? '',
        description: product?.description ?? '',
        intro: product?.intro ?? '',
        version: product?.version ?? '',
        website_url: product?.website_url ?? '',
        application_category: product?.application_category ?? '',
        operating_system: product?.operating_system ?? '',
        is_visible: product?.is_visible ?? false,
    });

    // On create the slug follows the name until it is edited by hand.
    const [slugEdited, setSlugEdited] = useState(isEdit);

    function submit(e: FormEvent) {
        e.preventDefault();

        const options = { preserveScroll: true, onSuccess: onDone };

        if (product) {
            form.submit(update(product.id), options);
        } else {
            form.submit(store(), options);
        }
    }

    function remove() {
        if (!product) {
            return;
        }

        if (
            !window.confirm(
                `Delete the product "${product.name}"? This is only possible once it has no categories.`,
            )
        ) {
            return;
        }

        router.delete(destroy(product.id), {
            preserveScroll: true,
            onFinish: onDone,
        });
    }

    return (
        <form onSubmit={submit} className="space-y-4">
            <div className="space-y-1.5">
                <Label htmlFor="product-name">Name</Label>
                <Input
                    id="product-name"
                    value={form.data.name}
                    onChange={(e) => {
                        const name = e.target.value;

                        form.setData((data) => ({
                            ...data,
                            name,
                            slug: slugEdited ? data.slug : slugify(name),
                        }));
                    }}
                    required
                    maxLength={120}
                    aria-invalid={form.errors.name ? true : undefined}
                    disabled={form.processing}
                />
                <InputError message={form.errors.name} />
            </div>

            <div className="space-y-1.5">
                <Label htmlFor="product-slug">
                    Slug{' '}
                    <span className="font-normal text-muted-foreground">
                        (optional)
                    </span>
                </Label>
                <Input
                    id="product-slug"
                    value={form.data.slug}
                    onChange={(e) => {
                        setSlugEdited(true);
                        form.setData(
                            'slug',
                            e.target.value
                                .toLowerCase()
                                .replace(/[^a-z0-9-]/g, '-'),
                        );
                    }}
                    className="font-mono text-sm"
                    placeholder="generated-from-name"
                    aria-describedby="product-slug-help"
                    aria-invalid={form.errors.slug ? true : undefined}
                    disabled={form.processing}
                />
                <p
                    id="product-slug-help"
                    className="text-xs text-muted-foreground"
                >
                    {isEdit
                        ? 'Used in the public address /docs/<slug>. Changing it breaks existing links.'
                        : 'Used in the public address /docs/<slug>. Generated from the name if empty.'}
                </p>
                <InputError message={form.errors.slug} />
            </div>

            <div className="space-y-1.5">
                <Label htmlFor="product-description">
                    Description{' '}
                    <span className="font-normal text-muted-foreground">
                        (optional)
                    </span>
                </Label>
                <Input
                    id="product-description"
                    value={form.data.description}
                    onChange={(e) =>
                        form.setData('description', e.target.value)
                    }
                    maxLength={300}
                    placeholder="Shown on the /docs hub"
                    disabled={form.processing}
                />
                <InputError message={form.errors.description} />
            </div>

            <div className="space-y-1.5">
                <div className="flex items-baseline justify-between gap-2">
                    <Label htmlFor="product-intro">
                        Intro{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <Counter value={form.data.intro} max={500} />
                </div>
                <textarea
                    id="product-intro"
                    rows={3}
                    value={form.data.intro}
                    onChange={(e) => form.setData('intro', e.target.value)}
                    placeholder="The lead on the product's docs home"
                    className={TEXTAREA}
                    disabled={form.processing}
                />
                <InputError message={form.errors.intro} />
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="product-version">
                        Version{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <Input
                        id="product-version"
                        value={form.data.version}
                        onChange={(e) =>
                            form.setData('version', e.target.value)
                        }
                        maxLength={40}
                        placeholder="e.g. 2.1"
                        disabled={form.processing}
                    />
                    <InputError message={form.errors.version} />
                </div>

                <div className="flex items-start gap-3 pt-6">
                    <Checkbox
                        id="product-visible"
                        checked={form.data.is_visible}
                        onCheckedChange={(checked) =>
                            form.setData('is_visible', checked === true)
                        }
                        disabled={form.processing}
                        className="mt-0.5"
                    />
                    <div className="space-y-0.5">
                        <Label htmlFor="product-visible">Visible</Label>
                        <p className="text-xs text-muted-foreground">
                            Public on /docs. Hidden products return 404.
                        </p>
                    </div>
                </div>
            </div>

            <div className="space-y-1.5">
                <Label htmlFor="product-website">
                    Product website{' '}
                    <span className="font-normal text-muted-foreground">
                        (optional)
                    </span>
                </Label>
                <Input
                    id="product-website"
                    value={form.data.website_url}
                    onChange={(e) =>
                        form.setData('website_url', e.target.value)
                    }
                    maxLength={255}
                    placeholder="/ai-laptop-solver/"
                    aria-describedby="product-website-help"
                    aria-invalid={form.errors.website_url ? true : undefined}
                    disabled={form.processing}
                />
                <p
                    id="product-website-help"
                    className="text-xs text-muted-foreground"
                >
                    e.g. /ai-laptop-solver/ or https://example.com/product
                </p>
                <InputError message={form.errors.website_url} />
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor="product-category">
                        Software category{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <NativeSelect
                        id="product-category"
                        value={form.data.application_category}
                        onChange={(e) =>
                            form.setData('application_category', e.target.value)
                        }
                        aria-invalid={
                            form.errors.application_category ? true : undefined
                        }
                        disabled={form.processing}
                    >
                        <option value="">None</option>
                        {softwareCategories.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={form.errors.application_category} />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="product-os">
                        Operating system{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <Input
                        id="product-os"
                        value={form.data.operating_system}
                        onChange={(e) =>
                            form.setData('operating_system', e.target.value)
                        }
                        maxLength={120}
                        placeholder="e.g. Windows 10, Windows 11"
                        aria-invalid={
                            form.errors.operating_system ? true : undefined
                        }
                        disabled={form.processing}
                    />
                    <InputError message={form.errors.operating_system} />
                </div>
            </div>

            <DialogFooter className="gap-2 pt-2 sm:justify-between">
                {product ? (
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={remove}
                        disabled={form.processing}
                    >
                        Delete product
                    </Button>
                ) : (
                    <span />
                )}
                <div className="flex flex-col-reverse gap-2 sm:flex-row">
                    <DialogClose asChild>
                        <Button type="button" variant="outline">
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button type="submit" disabled={form.processing}>
                        {form.processing
                            ? 'Saving…'
                            : isEdit
                              ? 'Save product'
                              : 'Add product'}
                    </Button>
                </div>
            </DialogFooter>
        </form>
    );
}

export default function ProductDialog({
    product,
    softwareCategories,
    open,
    onOpenChange,
}: Props) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {product ? 'Edit product' : 'Add product'}
                    </DialogTitle>
                    <DialogDescription>
                        A product is its own docs site, with its own categories,
                        pages and search.
                    </DialogDescription>
                </DialogHeader>
                <ProductForm
                    key={product?.id ?? 'new'}
                    product={product}
                    softwareCategories={softwareCategories}
                    onDone={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}
