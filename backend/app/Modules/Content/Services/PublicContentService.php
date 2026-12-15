<?php

namespace App\Modules\Content\Services;

use Illuminate\Support\Facades\DB;

class PublicContentService
{
    public function index(string $resource)
    {
        abort_unless(
            in_array($resource, PlatformResources::CONTENT, true),
            404
        );

        $query = DB::table(PlatformResources::TABLES[$resource])
            ->where('status', 'published');

        if ($resource === 'entries') {
            return $query
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->where(function ($q) {
                    $q->whereNull('content_category_id')
                        ->orWhereExists(function ($category) {
                            $category->selectRaw('1')
                                ->from('content_categories')
                                ->whereColumn(
                                    'content_categories.id',
                                    'content_entries.content_category_id'
                                )
                                ->where('is_active', true);
                        });
                })
                ->orderByDesc('published_at')
                ->paginate(12, [
                    'public_id', 'slug', 'content_type',
                    'title_ar', 'title_en',
                    'summary_ar', 'summary_en', 'published_at',
                ]);
        }

        if ($resource === 'faqs') {
            return $query->orderBy('sort_order')->orderBy('id')
                ->paginate(25, [
                    'public_id', 'question_ar', 'question_en',
                    'answer_ar', 'answer_en',
                ]);
        }

        return $query
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->orderByDesc('starts_at')
            ->paginate(12, [
                'public_id', 'title_ar', 'title_en',
                'body_ar', 'body_en', 'starts_at', 'ends_at',
            ]);
    }

    public function article(string $slug): object
    {
        $record = DB::table('content_entries as e')
            ->leftJoin('content_categories as c', 'c.id', '=', 'e.content_category_id')
            ->where('e.slug', $slug)
            ->where('e.status', 'published')
            ->whereNotNull('e.published_at')
            ->where('e.published_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('e.content_category_id')
                    ->orWhere('c.is_active', true);
            })
            ->first([
                'e.public_id', 'e.slug', 'e.content_type',
                'e.title_ar', 'e.title_en',
                'e.summary_ar', 'e.summary_en',
                'e.body_ar', 'e.body_en', 'e.published_at',
            ]);

        abort_unless($record, 404);

        return $record;
    }
}