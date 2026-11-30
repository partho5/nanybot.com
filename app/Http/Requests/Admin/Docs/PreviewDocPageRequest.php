<?php

namespace App\Http\Requests\Admin\Docs;

use App\Enums\DocPageStatus;
use App\Models\DocPage;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * The docs editor's unsaved-preview payload. Lenient like PreviewArticleRequest: a half-written
 * page must still be previewable. Docs are admin-only; the admin middleware already guards the route.
 */
class PreviewDocPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['page_id', 'doc_category_id', 'slug'] as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The saved page being edited. Its id, never its slug (slugs are unique per product only).
            'page_id' => ['nullable', 'integer', Rule::exists(DocPage::class, 'id')],
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:180'],
            'doc_category_id' => ['required', 'integer', 'exists:doc_categories,id'],
            'lead' => ['nullable', 'string', 'max:300'],
            'meta_description' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(DocPageStatus::class)],
        ];
    }

    /** This opens in a new tab, so explain the problem on the page instead of redirecting. */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response(
            "The preview could not be built:\n- ".$validator->errors()->all()[0]."\n\nGo back to the editor and fix the field.",
            422,
            ['Content-Type' => 'text/plain; charset=utf-8', 'X-Robots-Tag' => 'noindex'],
        ));
    }
}
