import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/admin/docs/categories';

type CategoryFormData = {
    doc_product_id: number;
    name: string;
    slug: string;
    description: string;
};

/** Adds a category to the given product. Remount (key) it when the product changes. */
export default function AddCategoryForm({ productId }: { productId: number }) {
    const form = useForm<CategoryFormData>({
        doc_product_id: productId,
        name: '',
        slug: '',
        description: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();

        form.submit(store(), {
            preserveScroll: true,
            onSuccess: () => form.reset('name', 'slug', 'description'),
        });
    }

    return (
        <form
            onSubmit={submit}
            aria-label="Add a category"
            className="space-y-4 rounded-xl border bg-card p-4"
        >
            <h2 className="text-sm font-semibold">Add a category</h2>
            <div className="grid gap-3 sm:grid-cols-3">
                <div className="grid gap-1.5">
                    <Label htmlFor="category-name">Name</Label>
                    <Input
                        id="category-name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                        maxLength={120}
                        placeholder="e.g. Getting started"
                        aria-invalid={form.errors.name ? true : undefined}
                        disabled={form.processing}
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="category-slug">
                        Slug{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <Input
                        id="category-slug"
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
                        placeholder="auto-generated"
                        aria-invalid={form.errors.slug ? true : undefined}
                        disabled={form.processing}
                    />
                    <InputError message={form.errors.slug} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="category-description">
                        Description{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <Input
                        id="category-description"
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                        maxLength={300}
                        disabled={form.processing}
                    />
                    <InputError message={form.errors.description} />
                </div>
            </div>
            <Button type="submit" disabled={form.processing}>
                <Plus /> {form.processing ? 'Adding…' : 'Add category'}
            </Button>
        </form>
    );
}
