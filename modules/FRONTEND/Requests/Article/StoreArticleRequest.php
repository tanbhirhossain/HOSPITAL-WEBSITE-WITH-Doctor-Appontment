<?php

namespace Modules\FRONTEND\Requests\Article;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\FRONTEND\Models\Article;

class StoreArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in([Article::NEWS, Article::BLOG])],
            'title' => ['required', 'string', 'max:180'],
            // Unique per kind, so the same title may appear as news and blog.
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('articles', 'slug')->where('kind', $this->input('kind'))],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'translations' => ['nullable', 'array'],
            'translations.bn' => ['nullable', 'array'],
            'translations.bn.title' => ['nullable', 'string', 'max:180'],
            'translations.bn.excerpt' => ['nullable', 'string', 'max:500'],
            'translations.bn.body' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:500'],
            'author' => ['nullable', 'string', 'max:120'],
            'published_at' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'in:active,draft'],
            // Identifies files uploaded before this record existed. Not a
            // persisted column - consumed by the controller and discarded.
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
