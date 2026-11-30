<?php

namespace App\Http\Requests\Admin\Docs;

use App\Models\DocCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A category's product is set on create only: its pages carry the product id, so moving a
 * category to another product would leave them inconsistent. Update ignores doc_product_id.
 */
class SaveDocCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('slug') && $this->input('slug') === '') {
            $this->merge(['slug' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $category = $this->route('category');
        $isUpdate = $category instanceof DocCategory;

        $productId = $isUpdate ? $category->doc_product_id : (int) $this->input('doc_product_id');

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            // Unique per product: the same slug may exist in another product.
            'slug' => [
                'nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('doc_categories', 'slug')
                    ->where('doc_product_id', $productId)
                    ->ignore($isUpdate ? $category->id : null),
            ],
            'description' => ['nullable', 'string', 'max:300'],
        ];

        if (! $isUpdate) {
            $rules['doc_product_id'] = ['required', 'integer', 'exists:doc_products,id'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Use lowercase letters, numbers and single hyphens only.',
            'slug.unique' => 'Another category in this product already uses this slug.',
        ];
    }
}
