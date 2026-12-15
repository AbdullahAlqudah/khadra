<?php

namespace App\Modules\Content\Services;

class PlatformResources
{
    public const TABLES = [
        'initiatives' => 'corporate_initiatives',
        'partnerships' => 'corporate_partnerships',
        'metrics' => 'sustainability_metrics',
        'records' => 'sustainability_records',
        'targets' => 'sustainability_targets',
        'categories' => 'content_categories',
        'entries' => 'content_entries',
        'faqs' => 'content_faqs',
        'announcements' => 'content_announcements',
        'campaigns' => 'content_campaigns',
    ];

    public const CONTENT = [
        'entries', 'faqs', 'announcements', 'campaigns',
    ];

    public static function rules(string $resource): array
    {
        $names = [
            'name_ar' => 'required|string|max:150',
            'name_en' => 'required|string|max:150',
        ];

        $titles = [
            'title_ar' => 'required|string|max:200',
            'title_en' => 'required|string|max:200',
        ];

        $body = [
            'body_ar' => 'required|string|max:100000',
            'body_en' => 'required|string|max:100000',
        ];

        $period = [
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on',
        ];

        $window = [
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
        ];

        $organization = [
            'organization_id' => 'required|integer|exists:organizations,id',
        ];

        $metric = [
            'sustainability_metric_id' =>
                'required|integer|exists:sustainability_metrics,id',
        ];

        return match ($resource) {
            'initiatives' => [
                ...$organization,
                ...$names,
                ...$period,
                'description_ar' => 'required|string|max:10000',
                'description_en' => 'required|string|max:10000',
                'initiative_type' =>
                    'required|in:education,community,environment,research,development',
            ],
            'partnerships' => [
                ...$organization,
                ...$period,
                'partner_organization_id' =>
                    'required|integer|different:organization_id|exists:organizations,id',
                'title' => 'required|string|max:200',
                'scope' => 'required|string|max:10000',
            ],
            'metrics' => [
                ...$names,
                'code' => 'required|alpha_dash:ascii|max:60',
                'unit' => 'required|in:m3,liter,kwh,kg,tonne,count',
                'direction' => 'required|in:at_most,at_least',
            ],
            'records' => [
                ...$organization,
                ...$metric,
                'recorded_on' => 'required|date_format:Y-m-d|before_or_equal:today',
                'value' => 'required|numeric|decimal:0,3|min:0|max:999999999999',
                'source' => 'required|string|max:255',
                'notes' => 'nullable|string|max:5000',
            ],
            'targets' => [
                ...$organization,
                ...$metric,
                ...$period,
                'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
                'target_value' => 'required|numeric|decimal:0,3|min:0|max:999999999999',
            ],
            'categories' => [
                ...$names,
                'slug' => 'required|alpha_dash:ascii|max:150',
            ],
            'entries' => [
                ...$titles,
                ...$body,
                'slug' => 'required|alpha_dash:ascii|max:150',
                'content_type' => 'required|in:article,news,page',
                'content_category_id' =>
                    'nullable|integer|exists:content_categories,id',
                'summary_ar' => 'nullable|string|max:2000',
                'summary_en' => 'nullable|string|max:2000',
            ],
            'faqs' => [
                'question_ar' => 'required|string|max:500',
                'question_en' => 'required|string|max:500',
                'answer_ar' => 'required|string|max:10000',
                'answer_en' => 'required|string|max:10000',
                'sort_order' => 'required|integer|min:0|max:100000',
            ],
            'announcements' => [
                ...$titles,
                ...$body,
                ...$window,
            ],
            'campaigns' => [
                ...$titles,
                ...$body,
                ...$window,
                'campaign_type' => 'required|in:awareness,education,community',
            ],
            default => abort(404),
        };
    }

    public static function allows(
        string $resource,
        string $from,
        string $to
    ): bool {
        $rules = match ($resource) {
            'initiatives', 'partnerships' => [
                'draft' => ['active', 'cancelled'],
                'active' => ['completed', 'cancelled'],
            ],
            'records' => [
                'pending' => ['verified', 'rejected'],
            ],
            'targets' => [
                'active' => ['closed', 'cancelled'],
            ],
            'entries', 'faqs', 'announcements', 'campaigns' => [
                'draft' => ['published', 'archived'],
                'published' => ['draft', 'archived'],
                'archived' => ['draft'],
            ],
            default => [],
        };

        return in_array($to, $rules[$from] ?? [], true);
    }
}