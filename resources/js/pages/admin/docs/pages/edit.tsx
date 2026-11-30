import { Head, router } from '@inertiajs/react';
import DocPageForm from '@/components/docs/doc-page-form';
import FlashMessages from '@/components/flash-messages';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/admin/docs';
import { destroy, edit } from '@/routes/admin/docs/pages';
import type { BreadcrumbItem } from '@/types';
import type { DocCategoryOptionGroup, DocPageDetail } from '@/types/docs';

type Props = {
    page: DocPageDetail;
    categoryOptions: DocCategoryOptionGroup[];
    preselectCategoryId: number | null;
};

export default function DocPageEdit({
    page,
    categoryOptions,
    preselectCategoryId,
}: Props) {
    const backUrl = index({ query: { product: page.doc_product_id } });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Docs', href: backUrl },
        { title: page.title, href: edit(page.id) },
    ];

    function handleDelete() {
        if (!window.confirm(`Delete "${page.title}"? This cannot be undone.`)) {
            return;
        }

        router.delete(destroy(page.id));
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Edit: ${page.title}`} />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <FlashMessages />
                <div className="flex items-start justify-between gap-4">
                    <Heading title="Edit page" />
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        onClick={handleDelete}
                    >
                        Delete
                    </Button>
                </div>
                <DocPageForm
                    key={page.id}
                    page={page}
                    categoryOptions={categoryOptions}
                    preselectCategoryId={preselectCategoryId}
                    indexUrl={backUrl.url}
                />
            </div>
        </AppLayout>
    );
}
