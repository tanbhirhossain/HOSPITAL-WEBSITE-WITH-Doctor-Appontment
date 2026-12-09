<?php

namespace Modules\FRONTEND\Requests\Article;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\FRONTEND\Models\Article;

class UpdateArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $article = $this->route('article');
        $id = is_object($article) ? $article->id : $article;
        $kind = $this->input('kind');

        return [
            'kind' => ['required', 'string', Rule::in([Article::NEWS, Article::BLOG])],
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                Rule::unique('articles', 'slug')
                    ->where('kind', $kind)
                    ->ignore($id),
            ],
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
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
