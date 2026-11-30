import { Head } from '@inertiajs/react';
import DocPageForm from '@/components/docs/doc-page-form';
import FlashMessages from '@/components/flash-messages';
import Heading from '@/components/heading';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/admin/docs';
import { create } from '@/routes/admin/docs/pages';
import type { BreadcrumbItem } from '@/types';
import type { DocCategoryOptionGroup } from '@/types/docs';

type Props = {
    page: null;
    categoryOptions: DocCategoryOptionGroup[];
    preselectCategoryId: number | null;
};

export default function DocPageCreate({
    categoryOptions,
    preselectCategoryId,
}: Props) {
    // Back to the product the new page's category belongs to.
    const productId =
        categoryOptions.find((group) =>
            group.categories.some((c) => c.id === preselectCategoryId),
        )?.product.id ?? null;

    const backUrl = productId
        ? index({ query: { product: productId } })
        : index();

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Docs', href: backUrl },
        { title: 'New page', href: create() },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="New docs page" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <FlashMessages />
                <Heading
                    title="New page"
                    description="Write a docs page, then publish it now or save it as a draft. Drafts autosave."
                />
                <DocPageForm
                    categoryOptions={categoryOptions}
                    preselectCategoryId={preselectCategoryId}
                    indexUrl={backUrl.url}
                />
            </div>
        </AppLayout>
    );
}
