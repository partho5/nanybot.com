<?php

namespace App\Http\Requests\Admin\Docs;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create, update and autosave share these rules. Slugs are unique per product: the product is
 * the one that owns the chosen category, so the unique check follows the category.
 */
class SaveDocPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['slug', 'doc_category_id', 'lead', 'meta_description'] as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $page = $this->route('page');
        $categoryId = $this->input('doc_category_id');
        $productId = $categoryId ? DocCategory::query()->whereKey($categoryId)->value('doc_product_id') : null;

        return [
            'title' => ['required', 'string', 'max:200'],
            // Optional: the writer derives a unique slug from the title.
            'slug' => [
                'nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(DocPage::RESERVED_SLUGS),
                Rule::unique('doc_pages', 'slug')
                    ->where('doc_product_id', $productId)
                    ->ignore($page instanceof DocPage ? $page->id : null),
            ],
            'doc_category_id' => ['required', 'integer', 'exists:doc_categories,id'],
            'lead' => ['nullable', 'string', 'max:300'],
            'meta_description' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(DocPageStatus::class)],
            'show_on_home' => ['boolean'],
            // Cloudinary URLs uploaded this session; purged again if they did not make it into the body.
            'uploaded_images' => ['nullable', 'array', 'max:100'],
            'uploaded_images.*' => ['string', 'url:https', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.not_in' => 'The slug must not be one of these reserved words: '.implode(', ', DocPage::RESERVED_SLUGS).'. That slug is the product search page.',
            'slug.regex' => 'Use lowercase letters, numbers and single hyphens only.',
            'slug.unique' => 'Another page in this product already uses this slug.',
        ];
    }
}
