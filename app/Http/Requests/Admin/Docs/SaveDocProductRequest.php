<?php

namespace App\Http\Requests\Admin\Docs;

use App\Enums\SoftwareCategory;
use App\Models\DocProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDocProductRequest extends FormRequest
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
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:120'],
            // Optional: the controller derives it from the name when creating.
            'slug' => [
                'nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('doc_products', 'slug')->ignore($product instanceof DocProduct ? $product->id : null),
            ],
            'description' => ['nullable', 'string', 'max:300'],
            'intro' => ['nullable', 'string', 'max:500'],
            'version' => ['nullable', 'string', 'max:40'],
            // A site path ("/ai-laptop-solver/") or a full http(s) URL.
            'website_url' => ['nullable', 'string', 'max:255', 'regex:~^(/(?!/)\S*|https?://\S+)$~i'],
            'application_category' => ['nullable', 'string', Rule::enum(SoftwareCategory::class)],
            'operating_system' => ['nullable', 'string', 'max:120'],
            'is_visible' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Use lowercase letters, numbers and single hyphens only.',
            'website_url.regex' => 'Use a path starting with / or a full http(s) URL.',
            'slug.unique' => 'Another product already uses this slug.',
        ];
    }
}
